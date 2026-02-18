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
    public function index()
    {
        if (!auth()->check()) {
            return redirect()->route('auth.login')
                ->with('error', 'Veuillez vous connecter pour finaliser votre commande.');
        }

        $cartItems = $this->getCartItems();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart')->with('error', 'Votre panier est vide.');
        }

        $subtotal = $cartItems->sum('subtotal');
        $shipping = $subtotal > 50 ? 0 : 5.99;
        $tax      = $subtotal * 0.20;
        $total    = $subtotal + $shipping + $tax;

        $user     = auth()->user();
        $userInfo = [
            'email'  => $user->email,
            'pseudo' => $user->pseudo ?? $user->name,
        ];

        return Inertia::render('Checkout', [
            'cartItems' => $cartItems->map(fn($item) => [
                'id'         => $item->id,
                'product_id' => $item->product_id,
                'name'       => $item->product->name,
                'price'      => $item->price,
                'quantity'   => $item->quantity,
                'size'       => $item->size,
                'color'      => $item->color,
                'subtotal'   => $item->subtotal,
                'image'      => $item->product->images->where('is_main', true)->first()?->image_path
                    ?? $item->product->images->first()?->image_path
                    ?? null,
            ]),
            'summary' => [
                'subtotal' => $subtotal,
                'shipping' => $shipping,
                'tax'      => $tax,
                'total'    => $total,
                'discount' => 0,
            ],
            'userInfo' => $userInfo,
        ]);
    }

    public function store(Request $request)
    {
        try {
            if (!auth()->check()) {
                return redirect()->route('auth.login')
                    ->with('error', 'Veuillez vous connecter pour finaliser votre commande.');
            }

            Log::info('Checkout attempt started', ['user_id' => auth()->id()]);

            $validated = $request->validate([
                'email'       => 'required|email',
                'first_name'  => 'required|string|max:255',
                'last_name'   => 'required|string|max:255',
                'phone'       => 'required|string|max:20',
                'address'     => 'required|string|max:255',
                'city'        => 'required|string|max:100',
                'postal_code' => 'required|string|max:20',
                'country'     => 'required|string|max:100',
                'notes'       => 'nullable|string|max:500',
                'promo_code'  => 'nullable|string',
            ]);

            $cartItems = $this->getCartItems();

            if ($cartItems->isEmpty()) {
                return back()->withInput()->with('error', 'Votre panier est vide.');
            }

            $subtotal = $cartItems->sum('subtotal');
            $shipping = $subtotal > 50 ? 0 : 5.99;
            $tax      = $subtotal * 0.20;
            $discount = 0;

            $promoCode = null;
            if ($request->filled('promo_code')) {
                $promoCode = PromoCode::where('code', $request->promo_code)->first();

                if ($promoCode && $promoCode->isValid($subtotal)) {
                    $discount = $promoCode->calculateDiscount($subtotal);
                }
            }

            $total = $subtotal + $shipping + $tax - $discount;

            DB::beginTransaction();

            try {
                $order = Order::create([
                    'user_id'        => auth()->id(),
                    'order_number'   => $this->generateOrderNumber(),
                    'status'         => 'pending',
                    'total'          => $total,
                    'payment_method' => 'bank_transfer',
                    'address'        => $validated['address'],
                    'city'           => $validated['city'],
                    'country'        => $validated['country'],
                    'postal_code'    => $validated['postal_code'],
                ]);

                foreach ($cartItems as $cartItem) {
                    $product = $cartItem->product->load('sizes');

                    // ── Vérification et décrémentation du bon stock ──────────
                    if ($product->sizes->isNotEmpty() && $cartItem->size) {
                        $sizeVariant = $product->sizes->firstWhere('size', $cartItem->size);

                        if (!$sizeVariant || $sizeVariant->stock_quantity < $cartItem->quantity) {
                            throw new \Exception("Stock insuffisant pour le produit : {$product->name} (taille {$cartItem->size})");
                        }

                        // Décrémente le stock de la taille concernée
                        $product->sizes()
                            ->where('size', $cartItem->size)
                            ->decrement('stock_quantity', $cartItem->quantity);
                    } else {
                        if ($product->stock_quantity < $cartItem->quantity) {
                            throw new \Exception("Stock insuffisant pour le produit : {$product->name}");
                        }

                        $product->decrement('stock_quantity', $cartItem->quantity);
                    }
                    // ─────────────────────────────────────────────────────────

                    OrderItem::create([
                        'order_id'   => $order->id,
                        'product_id' => $cartItem->product_id,
                        'quantity'   => $cartItem->quantity,
                        'price'      => $cartItem->price,
                        'size'       => $cartItem->size,
                        'color'      => $cartItem->color,
                    ]);
                }

                if ($promoCode) {
                    $promoCode->incrementUsage();
                }

                Cart::forUserOrSession(auth()->id(), Session::getId())->delete();

                DB::commit();

                Log::info('Order created successfully', ['order_number' => $order->order_number]);

                return Inertia::location(route('checkout.confirmation', $order->order_number));
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Transaction failed: ' . $e->getMessage());
                throw $e;
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withInput()->withErrors($e->errors())
                ->with('error', 'Veuillez vérifier le formulaire.');
        } catch (\Exception $e) {
            Log::error('Order creation failed: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return back()->withInput()
                ->with('error', 'Une erreur est survenue. Veuillez réessayer.');
        }
    }

    public function confirmation($orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)
            ->with(['items.product.images'])
            ->firstOrFail();

        if (!auth()->check() || $order->user_id !== auth()->id()) {
            abort(403, 'Accès non autorisé.');
        }

        $bankInfo = [
            'bank_name'      => 'BSIC',
            'account_holder' => 'Trendiol SARL',
            'iban'           => 'FR76 XXXX XXXX XXXX XXXX XXXX XXX',
            'bic'            => 'XXXXXXXX',
            'reference'      => $order->order_number,
        ];

        return Inertia::render('OrderConfirmation', [
            'order' => [
                'order_number' => $order->order_number,
                'total'        => $order->total,
                'status'       => $order->status,
                'created_at'   => $order->created_at->format('d/m/Y H:i'),
                'address'      => $order->address,
                'city'         => $order->city,
                'postal_code'  => $order->postal_code,
                'country'      => $order->country,
                'items'        => $order->items->map(fn($item) => [
                    'name'     => $item->product->name,
                    'quantity' => $item->quantity,
                    'price'    => $item->price,
                    'size'     => $item->size,
                    'color'    => $item->color,
                    'subtotal' => $item->quantity * $item->price,
                    'image'    => $item->product->images->where('is_main', true)->first()?->image_path
                        ?? $item->product->images->first()?->image_path
                        ?? null,
                ]),
            ],
            'bankInfo' => $bankInfo,
        ]);
    }

    public function applyPromoCode(Request $request)
    {
        try {
            if (!auth()->check()) {
                return response()->json(['success' => false, 'message' => 'Non authentifié.'], 401);
            }

            $validated  = $request->validate(['code' => 'required|string']);
            $promoCode  = PromoCode::where('code', $validated['code'])->first();

            if (!$promoCode) {
                return response()->json(['success' => false, 'message' => 'Code promo invalide.'], 422);
            }

            $cartItems = $this->getCartItems();
            $subtotal  = $cartItems->sum('subtotal');

            if (!$promoCode->isValid($subtotal)) {
                $message = 'Ce code promo n\'est pas valide.';

                if ($promoCode->min_purchase && $subtotal < $promoCode->min_purchase) {
                    $message = "Achat minimum de " . number_format($promoCode->min_purchase, 2) . "€ requis.";
                } elseif ($promoCode->max_uses && $promoCode->used_count >= $promoCode->max_uses) {
                    $message = 'Ce code promo a atteint sa limite d\'utilisation.';
                } elseif ($promoCode->end_date && now()->gt($promoCode->end_date)) {
                    $message = 'Ce code promo a expiré.';
                }

                return response()->json(['success' => false, 'message' => $message], 422);
            }

            $discount = $promoCode->calculateDiscount($subtotal);

            return response()->json([
                'success'  => true,
                'message'  => 'Code promo appliqué !',
                'discount' => $discount,
                'type'     => $promoCode->type,
                'value'    => $promoCode->value,
            ]);
        } catch (\Exception $e) {
            Log::error('Promo code error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Une erreur est survenue.'], 500);
        }
    }

    protected function getCartItems()
    {
        $userId    = auth()->id();
        $sessionId = Session::getId();

        return Cart::with(['product.images', 'product.sizes'])
            ->forUserOrSession($userId, $sessionId)
            ->get();
    }

    protected function generateOrderNumber(): string
    {
        $prefix = 'CMD';
        $date   = now()->format('Ymd');
        $count  = Order::whereDate('created_at', today())->count() + 1;

        return sprintf('%s-%s-%04d', $prefix, $date, $count);
    }
}
