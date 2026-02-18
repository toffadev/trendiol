<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PromoCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class CheckoutController extends Controller
{
    /**
     * Afficher la page de checkout
     */
    public function index()
    {
        // Vérifier que l'utilisateur est connecté
        if (!auth()->check()) {
            return redirect()->route('auth.login')
                ->with('error', 'Please login to proceed to checkout.');
        }

        $cartItems = $this->getCartItems();

        // Vérifier si le panier est vide
        if ($cartItems->isEmpty()) {
            return redirect()->route('cart')->with('error', 'Your cart is empty.');
        }

        // Calculer les totaux
        $subtotal = $cartItems->sum('subtotal');
        $shipping = $subtotal > 50 ? 0 : 5.99;
        $tax = $subtotal * 0.20; // TVA 20%
        $total = $subtotal + $shipping + $tax;

        // Récupérer les informations utilisateur
        $user = auth()->user();
        $userInfo = [
            'email' => $user->email,
            'pseudo' => $user->pseudo ?? $user->name,
        ];

        return Inertia::render('Checkout', [
            'cartItems' => $cartItems->map(function ($item) {
                return [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'name' => $item->product->name,
                    'price' => $item->price,
                    'quantity' => $item->quantity,
                    'size' => $item->size,
                    'color' => $item->color,
                    'subtotal' => $item->subtotal,
                    'image' => $item->product->images->where('is_main', true)->first()?->image_path
                        ?? $item->product->images->first()?->image_path
                        ?? null,
                ];
            }),
            'summary' => [
                'subtotal' => $subtotal,
                'shipping' => $shipping,
                'tax' => $tax,
                'total' => $total,
                'discount' => 0,
            ],
            'userInfo' => $userInfo,
        ]);
    }

    /**
     * Traiter la commande
     */
    public function store(Request $request)
    {
        try {
            // Vérifier que l'utilisateur est connecté
            if (!auth()->check()) {
                Log::warning('Checkout attempt without authentication');
                return redirect()->route('auth.login')
                    ->with('error', 'Please login to complete your order.');
            }

            // Log pour déboguer
            Log::info('Checkout attempt started', [
                'user_id' => auth()->id(),
                'request_data' => $request->except(['password', 'password_confirmation'])
            ]);

            $validated = $request->validate([
                'email' => 'required|email',
                'first_name' => 'required|string|max:255',
                'last_name' => 'required|string|max:255',
                'phone' => 'required|string|max:20',
                'address' => 'required|string|max:255',
                'city' => 'required|string|max:100',
                'postal_code' => 'required|string|max:20',
                'country' => 'required|string|max:100',
                'notes' => 'nullable|string|max:500',
                'promo_code' => 'nullable|string',
            ]);

            Log::info('Validation passed');

            $cartItems = $this->getCartItems();

            // Vérifier si le panier est vide
            if ($cartItems->isEmpty()) {
                Log::warning('Cart is empty', ['user_id' => auth()->id()]);
                return back()
                    ->withInput()
                    ->with('error', 'Your cart is empty.');
            }

            Log::info('Cart items count: ' . $cartItems->count());

            // Calculer les totaux
            $subtotal = $cartItems->sum('subtotal');
            $shipping = $subtotal > 50 ? 0 : 5.99;
            $tax = $subtotal * 0.20;
            $discount = 0;

            // Appliquer le code promo si fourni
            $promoCode = null;
            if ($request->filled('promo_code')) {
                Log::info('Promo code provided: ' . $request->promo_code);

                $promoCode = PromoCode::where('code', $request->promo_code)->first();

                if ($promoCode && $promoCode->isValid($subtotal)) {
                    $discount = $promoCode->calculateDiscount($subtotal);
                    Log::info('Promo code applied, discount: ' . $discount);
                } else {
                    Log::warning('Invalid promo code: ' . $request->promo_code);
                }
            }

            $total = $subtotal + $shipping + $tax - $discount;

            Log::info('Totals calculated', [
                'subtotal' => $subtotal,
                'shipping' => $shipping,
                'tax' => $tax,
                'discount' => $discount,
                'total' => $total
            ]);

            DB::beginTransaction();

            try {
                // Générer le numéro de commande
                $orderNumber = $this->generateOrderNumber();

                // Créer la commande
                $orderData = [
                    'user_id' => auth()->id(),
                    'order_number' => $orderNumber,
                    'status' => 'pending',
                    'total' => $total,
                    'payment_method' => 'bank_transfer',
                    'address' => $validated['address'],
                    'city' => $validated['city'],
                    'country' => $validated['country'],
                    'postal_code' => $validated['postal_code'],
                ];

                Log::info('Creating order with data:', $orderData);

                $order = Order::create($orderData);

                Log::info('Order created with ID: ' . $order->id);

                // Créer les items de commande
                foreach ($cartItems as $cartItem) {
                    // Vérifier le stock
                    if ($cartItem->product->stock_quantity < $cartItem->quantity) {
                        throw new \Exception("Insufficient stock for product: {$cartItem->product->name}");
                    }

                    $orderItemData = [
                        'order_id' => $order->id,
                        'product_id' => $cartItem->product_id,
                        'quantity' => $cartItem->quantity,
                        'price' => $cartItem->price,
                        'size' => $cartItem->size,
                        'color' => $cartItem->color,
                    ];

                    Log::info('Creating order item:', $orderItemData);

                    OrderItem::create($orderItemData);

                    // Déduire du stock
                    $cartItem->product->decrement('stock_quantity', $cartItem->quantity);

                    Log::info("Stock decremented for product {$cartItem->product_id}, new stock: " . $cartItem->product->fresh()->stock_quantity);
                }

                // Incrémenter l'utilisation du code promo si utilisé
                if ($promoCode) {
                    $promoCode->incrementUsage();
                    Log::info('Promo code usage incremented');
                }

                // Vider le panier
                $userId = auth()->id();
                $sessionId = Session::getId();
                Cart::forUserOrSession($userId, $sessionId)->delete();

                Log::info('Cart cleared');

                DB::commit();

                Log::info('Transaction committed successfully', ['order_number' => $order->order_number]);

                // ✅ MODIFICATION ICI : Utiliser Inertia::location pour forcer une navigation complète
                return \Inertia\Inertia::location(route('checkout.confirmation', $order->order_number));
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Database transaction failed: ' . $e->getMessage(), [
                    'trace' => $e->getTraceAsString()
                ]);
                throw $e;
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Validation failed', ['errors' => $e->errors()]);
            return back()
                ->withInput()
                ->withErrors($e->errors())
                ->with('error', 'Please check the form and try again.');
        } catch (\Exception $e) {
            Log::error('Order creation failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            return back()
                ->withInput()
                ->with('error', 'An error occurred while processing your order. Please try again.');
        }
    }

    /**
     * Afficher la page de confirmation avec les informations de paiement
     */
    public function confirmation($orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)
            ->with(['items.product.images'])
            ->firstOrFail();

        // Vérifier que la commande appartient à l'utilisateur
        if (!auth()->check() || $order->user_id !== auth()->id()) {
            abort(403, 'Unauthorized access to this order.');
        }

        // Informations bancaires (à adapter selon vos besoins)
        $bankInfo = [
            'bank_name' => 'BSIC',
            'account_holder' => 'Trendiol SARL',
            'iban' => 'FR76 XXXX XXXX XXXX XXXX XXXX XXX',
            'bic' => 'XXXXXXXX',
            'reference' => $order->order_number,
        ];
        // dd($bankInfo);
        return Inertia::render('OrderConfirmation', [
            'order' => [
                'order_number' => $order->order_number,
                'total' => $order->total,
                'status' => $order->status,
                'created_at' => $order->created_at->format('d/m/Y H:i'),
                'address' => $order->address,
                'city' => $order->city,
                'postal_code' => $order->postal_code,
                'country' => $order->country,
                'items' => $order->items->map(function ($item) {
                    return [
                        'name' => $item->product->name,
                        'quantity' => $item->quantity,
                        'price' => $item->price,
                        'size' => $item->size,
                        'color' => $item->color,
                        'subtotal' => $item->quantity * $item->price,
                        'image' => $item->product->images->where('is_main', true)->first()?->image_path
                            ?? $item->product->images->first()?->image_path
                            ?? null,
                    ];
                }),
            ],
            'bankInfo' => $bankInfo,
        ]);
    }

    /**
     * Appliquer un code promo (AJAX)
     */
    public function applyPromoCode(Request $request)
    {
        try {
            // Vérifier que l'utilisateur est connecté
            if (!auth()->check()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please login to apply promo codes.',
                ], 401);
            }

            $validated = $request->validate([
                'code' => 'required|string',
            ]);

            $promoCode = PromoCode::where('code', $validated['code'])->first();

            if (!$promoCode) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid promo code.',
                ], 422);
            }

            $cartItems = $this->getCartItems();
            $subtotal = $cartItems->sum('subtotal');

            if (!$promoCode->isValid($subtotal)) {
                $message = 'This promo code is not valid.';

                if ($promoCode->min_purchase && $subtotal < $promoCode->min_purchase) {
                    $message = "Minimum purchase of " . number_format($promoCode->min_purchase, 2) . "€ required.";
                } elseif ($promoCode->max_uses && $promoCode->used_count >= $promoCode->max_uses) {
                    $message = 'This promo code has reached its usage limit.';
                } elseif ($promoCode->end_date && now()->gt($promoCode->end_date)) {
                    $message = 'This promo code has expired.';
                }

                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 422);
            }

            $discount = $promoCode->calculateDiscount($subtotal);

            return response()->json([
                'success' => true,
                'message' => 'Promo code applied successfully!',
                'discount' => $discount,
                'type' => $promoCode->type,
                'value' => $promoCode->value,
            ]);
        } catch (\Exception $e) {
            Log::error('Promo code application failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'An error occurred while applying the promo code.',
            ], 500);
        }
    }

    /**
     * Récupérer les articles du panier
     */
    protected function getCartItems()
    {
        $userId = auth()->id();
        $sessionId = Session::getId();

        return Cart::with(['product.images'])
            ->forUserOrSession($userId, $sessionId)
            ->get();
    }

    /**
     * Générer un numéro de commande unique
     */
    protected function generateOrderNumber(): string
    {
        $prefix = 'CMD';
        $date = now()->format('Ymd');

        // Compter les commandes du jour
        $count = Order::whereDate('created_at', today())->count() + 1;

        // Format: CMD-20250216-0001
        return sprintf('%s-%s-%04d', $prefix, $date, $count);
    }
}
