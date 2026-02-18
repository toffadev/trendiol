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
    /**
     * Afficher la page panier
     */
    public function index()
    {
        $cartItems = $this->getCartItems();

        // Calculer les totaux
        $subtotal = $cartItems->sum('subtotal');
        $shipping = $subtotal > 50 ? 0 : 5.99;
        $tax = $subtotal * 0.20; // TVA 20%
        $total = $subtotal + $shipping + $tax;

        // Récupérer les 5 derniers produits pour les recommandations
        $recommendedProducts = Product::with('images')
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'price' => $product->price,
                    'rating' => rand(30, 50) / 10, // À remplacer par vraie note
                    'reviews_count' => rand(50, 3000), // À remplacer par vrai compte
                    'is_featured' => $product->is_featured,
                    'main_image' => $product->images->where('is_main', true)->first()?->image_path
                        ?? $product->images->first()?->image_path
                        ?? null,
                ];
            });

        return Inertia::render('Cart', [
            'cartItems' => $cartItems->map(function ($item) {
                return [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'name' => $item->product->name,
                    'slug' => $item->product->slug,
                    'price' => $item->price,
                    'quantity' => $item->quantity,
                    'size' => $item->size,
                    'color' => $item->color,
                    'subtotal' => $item->subtotal,
                    'stock_quantity' => $item->product->stock_quantity,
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
            ],
            'recommendedProducts' => $recommendedProducts,
        ]);
    }

    /**
     * Ajouter un produit au panier
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'size' => 'nullable|string',
            'color' => 'nullable|string',
        ]);

        $product = Product::findOrFail($validated['product_id']);

        // Vérifier le stock
        if ($product->stock_quantity < $validated['quantity']) {
            return back()->with('error', 'Insufficient stock available.');
        }

        $userId = auth()->id();
        $sessionId = $this->getOrCreateSessionId();

        // Vérifier si le produit existe déjà dans le panier (même taille/couleur)
        $existingCartItem = Cart::where('product_id', $validated['product_id'])
            ->where(function ($query) use ($userId, $sessionId) {
                if ($userId) {
                    $query->where('user_id', $userId);
                } else {
                    $query->where('session_id', $sessionId);
                }
            })
            ->where('size', $validated['size'] ?? null)
            ->where('color', $validated['color'] ?? null)
            ->first();

        if ($existingCartItem) {
            // Mettre à jour la quantité
            $newQuantity = $existingCartItem->quantity + $validated['quantity'];

            if ($product->stock_quantity < $newQuantity) {
                return back()->with('error', 'Cannot add more items. Stock limit reached.');
            }

            $existingCartItem->update([
                'quantity' => $newQuantity,
            ]);
        } else {
            // Créer un nouveau item dans le panier
            Cart::create([
                'user_id' => $userId,
                'session_id' => $sessionId,
                'product_id' => $validated['product_id'],
                'quantity' => $validated['quantity'],
                'size' => $validated['size'] ?? null,
                'color' => $validated['color'] ?? null,
                'price' => $product->price,
            ]);
        }

        return back()->with('success', 'Product added to cart successfully!');
    }

    /**
     * Mettre à jour la quantité d'un article dans le panier
     */
    public function update(Request $request, Cart $cart)
    {
        // Vérifier que l'item appartient à l'utilisateur
        if (!$this->userOwnsCartItem($cart)) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $product = $cart->product;

        // Vérifier le stock
        if ($product->stock_quantity < $validated['quantity']) {
            return back()->with('error', 'Insufficient stock available.');
        }

        $cart->update([
            'quantity' => $validated['quantity'],
        ]);

        return back()->with('success', 'Cart updated successfully!');
    }

    /**
     * Supprimer un article du panier
     */
    public function destroy(Cart $cart)
    {
        // Vérifier que l'item appartient à l'utilisateur
        if (!$this->userOwnsCartItem($cart)) {
            abort(403, 'Unauthorized action.');
        }

        $cart->delete();

        return back()->with('success', 'Product removed from cart.');
    }

    /**
     * Vider le panier
     */
    public function clear()
    {
        $userId = auth()->id();
        $sessionId = Session::getId();

        Cart::forUserOrSession($userId, $sessionId)->delete();

        return back()->with('success', 'Cart cleared successfully.');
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
     * Obtenir ou créer un ID de session
     */
    protected function getOrCreateSessionId(): string
    {
        if (!Session::has('cart_session_id')) {
            Session::put('cart_session_id', Session::getId());
        }

        return Session::get('cart_session_id');
    }

    /**
     * Vérifier si l'utilisateur possède cet item du panier
     */
    protected function userOwnsCartItem(Cart $cart): bool
    {
        $userId = auth()->id();
        $sessionId = Session::getId();

        if ($userId) {
            return $cart->user_id == $userId;
        }

        return $cart->session_id == $sessionId;
    }
}
