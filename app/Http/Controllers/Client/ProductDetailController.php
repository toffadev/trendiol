<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use Inertia\Inertia;

class ProductDetailController extends Controller
{
    /**
     * Afficher la page de détail d'un produit
     */
    public function show(string $slug)
    {
        // Récupérer le produit avec ses relations
        $product = Product::where('slug', $slug)
            ->where('is_active', true)
            ->with(['category.parent.parent', 'images'])
            ->firstOrFail();

        // Formater les données du produit
        $productData = [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'description' => $product->description,
            'price' => $product->price,
            'stock_quantity' => $product->stock_quantity,
            'sku' => $product->sku,
            'is_featured' => $product->is_featured,
            'rating' => rand(30, 50) / 10, // À remplacer par vraie note
            'reviews_count' => rand(50, 3000), // À remplacer par vrai compte
            'category' => [
                'id' => $product->category->id,
                'name' => $product->category->name,
                'slug' => $product->category->slug,
            ],
            'images' => $product->images->map(function ($image) {
                return [
                    'id' => $image->id,
                    'path' => $image->image_path,
                    'is_main' => $image->is_main,
                ];
            })->toArray(),
            'main_image' => $product->images->where('is_main', true)->first()?->image_path
                ?? $product->images->first()?->image_path
                ?? null,
        ];

        // Récupérer des produits similaires (même catégorie)
        $similarProducts = Product::where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->with('images')
            ->inRandomOrder()
            ->limit(6)
            ->get()
            ->map(function ($similarProduct) {
                return [
                    'id' => $similarProduct->id,
                    'name' => $similarProduct->name,
                    'slug' => $similarProduct->slug,
                    'price' => $similarProduct->price,
                    'rating' => rand(30, 50) / 10,
                    'reviews_count' => rand(50, 3000),
                    'main_image' => $similarProduct->images->where('is_main', true)->first()?->image_path
                        ?? $similarProduct->images->first()?->image_path
                        ?? null,
                ];
            });

        // Construire le breadcrumb
        $breadcrumb = $this->buildBreadcrumb($product->category, $product);

        return Inertia::render('ProductDetail', [
            'product' => $productData,
            'similarProducts' => $similarProducts,
            'breadcrumb' => $breadcrumb,
        ]);
    }

    /**
     * Construire le fil d'Ariane pour la page produit
     */
    protected function buildBreadcrumb(Category $category, Product $product): array
    {
        $breadcrumb = [
            ['label' => 'Home', 'url' => route('home')],
        ];

        // Si la catégorie a un grand-parent (niveau 2)
        if ($category->parent && $category->parent->parent) {
            $breadcrumb[] = [
                'label' => $category->parent->parent->name,
                'url' => route('shop', ['category' => $category->parent->parent->slug]),
            ];
            $breadcrumb[] = [
                'label' => $category->parent->name,
                'url' => route('shop', ['category' => $category->parent->slug]),
            ];
            $breadcrumb[] = [
                'label' => $category->name,
                'url' => route('shop', ['category' => $category->slug]),
            ];
        }
        // Si la catégorie a un parent (niveau 1)
        elseif ($category->parent) {
            $breadcrumb[] = [
                'label' => $category->parent->name,
                'url' => route('shop', ['category' => $category->parent->slug]),
            ];
            $breadcrumb[] = [
                'label' => $category->name,
                'url' => route('shop', ['category' => $category->slug]),
            ];
        }
        // Catégorie racine (niveau 0)
        else {
            $breadcrumb[] = [
                'label' => $category->name,
                'url' => route('shop', ['category' => $category->slug]),
            ];
        }

        // Ajouter le produit (dernier élément, sans lien)
        $breadcrumb[] = [
            'label' => $product->name,
            'url' => null,
        ];

        return $breadcrumb;
    }
}
