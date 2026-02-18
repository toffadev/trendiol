<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Inertia\Inertia;

class CartController extends Controller
{
    public function index()
    {
        $cartItems = $this->getCartItems();

        $subtotal = $cartItems->sum('subtotal');
        $shipping = $subtotal > 50 ? 0 : 5.99;
        $tax      = $subtotal * 0.20;
        $total    = $subtotal + $shipping + $tax;

        $recommendedProducts = Product::with('images')
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn($product) => [
                'id'           => $product->id,
                'name'         => $product->name,
                'slug'         => $product->slug,
                'price'        => $product->price,
                'rating'       => rand(30, 50) / 10,
                'reviews_count' => rand(50, 3000),
                'is_featured'  => $product->is_featured,
                'main_image'   => $product->images->where('is_main', true)->first()?->image_path
                    ?? $product->images->first()?->image_path
                    ?? null,
            ]);

        return Inertia::render('Cart', [
            'cartItems' => $cartItems->map(fn($item) => [
                'id'             => $item->id,
                'product_id'     => $item->product_id,
                'name'           => $item->product->name,
                'slug'           => $item->product->slug,
                'price'          => $item->price,
                'quantity'       => $item->quantity,
                'size'           => $item->size,
                'color'          => $item->color,
                'subtotal'       => $item->subtotal,
                'stock_quantity' => $item->size
                    ? ($item->product->sizes->firstWhere('size', $item->size)?->stock_quantity ?? $item->product->stock_quantity)
                    : $item->product->stock_quantity,
                'image' => $item->product->images->where('is_main', true)->first()?->image_path
                    ?? $item->product->images->first()?->image_path
                    ?? null,
            ]),
            'summary' => [
                'subtotal' => $subtotal,
                'shipping' => $shipping,
                'tax'      => $tax,
                'total'    => $total,
            ],
            'recommendedProducts' => $recommendedProducts,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity'   => 'required|integer|min:1',
            'size'       => 'nullable|string',
            'color'      => 'nullable|string',
        ]);

        $product = Product::with('sizes')->findOrFail($validated['product_id']);
        $size    = $validated['size'] ?? null;

        // ── Vérification du stock selon le type de produit ──────────────────
        if ($product->sizes->isNotEmpty()) {
            // Produit avec tailles : la taille est obligatoire
            if (!$size) {
                return back()->with('error', 'Veuillez sélectionner une taille avant d\'ajouter au panier.');
            }

            $sizeVariant = $product->sizes->firstWhere('size', $size);

            if (!$sizeVariant) {
                return back()->with('error', 'Cette taille n\'est pas disponible pour ce produit.');
            }

            if ($sizeVariant->stock_quantity < $validated['quantity']) {
                return back()->with('error', 'Stock insuffisant pour cette taille.');
            }
        } else {
            // Produit sans tailles : vérification stock global
            if ($product->stock_quantity < $validated['quantity']) {
                return back()->with('error', 'Stock insuffisant.');
            }
        }
        // ────────────────────────────────────────────────────────────────────

        $userId    = auth()->id();
        $sessionId = $this->getOrCreateSessionId();

        $existingCartItem = Cart::where('product_id', $validated['product_id'])
            ->where(function ($query) use ($userId, $sessionId) {
                if ($userId) {
                    $query->where('user_id', $userId);
                } else {
                    $query->where('session_id', $sessionId);
                }
            })
            ->where('size', $size)
            ->where('color', $validated['color'] ?? null)
            ->first();

        if ($existingCartItem) {
            $newQuantity = $existingCartItem->quantity + $validated['quantity'];

            // Revérifier le stock avec la nouvelle quantité cumulée
            if ($product->sizes->isNotEmpty()) {
                $sizeVariant = $product->sizes->firstWhere('size', $size);
                if ($sizeVariant->stock_quantity < $newQuantity) {
                    return back()->with('error', 'Impossible d\'ajouter plus d\'articles. Limite de stock atteinte.');
                }
            } else {
                if ($product->stock_quantity < $newQuantity) {
                    return back()->with('error', 'Impossible d\'ajouter plus d\'articles. Limite de stock atteinte.');
                }
            }

            $existingCartItem->update(['quantity' => $newQuantity]);
        } else {
            Cart::create([
                'user_id'    => $userId,
                'session_id' => $sessionId,
                'product_id' => $validated['product_id'],
                'quantity'   => $validated['quantity'],
                'size'       => $size,
                'color'      => $validated['color'] ?? null,
                'price'      => $product->price,
            ]);
        }

        return back()->with('success', 'Produit ajouté au panier avec succès !');
    }

    public function update(Request $request, Cart $cart)
    {
        if (!$this->userOwnsCartItem($cart)) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $product = $cart->product->load('sizes');

        // Vérifier le stock selon le type de produit
        if ($product->sizes->isNotEmpty() && $cart->size) {
            $sizeVariant = $product->sizes->firstWhere('size', $cart->size);
            if (!$sizeVariant || $sizeVariant->stock_quantity < $validated['quantity']) {
                return back()->with('error', 'Stock insuffisant pour cette taille.');
            }
        } else {
            if ($product->stock_quantity < $validated['quantity']) {
                return back()->with('error', 'Stock insuffisant.');
            }
        }

        $cart->update(['quantity' => $validated['quantity']]);

        return back()->with('success', 'Panier mis à jour !');
    }

    public function destroy(Cart $cart)
    {
        if (!$this->userOwnsCartItem($cart)) {
            abort(403, 'Unauthorized action.');
        }

        $cart->delete();

        return back()->with('success', 'Produit retiré du panier.');
    }

    public function clear()
    {
        $userId    = auth()->id();
        $sessionId = Session::getId();

        Cart::forUserOrSession($userId, $sessionId)->delete();

        return back()->with('success', 'Panier vidé.');
    }

    protected function getCartItems()
    {
        $userId    = auth()->id();
        $sessionId = Session::getId();

        return Cart::with(['product.images', 'product.sizes'])
            ->forUserOrSession($userId, $sessionId)
            ->get();
    }

    protected function getOrCreateSessionId(): string
    {
        if (!Session::has('cart_session_id')) {
            Session::put('cart_session_id', Session::getId());
        }

        return Session::get('cart_session_id');
    }

    protected function userOwnsCartItem(Cart $cart): bool
    {
        $userId    = auth()->id();
        $sessionId = Session::getId();

        if ($userId) {
            return $cart->user_id == $userId;
        }

        return $cart->session_id == $sessionId;
    }
}
