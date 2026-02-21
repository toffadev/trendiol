<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Inertia\Inertia;

class HomeController extends Controller
{
    public function index()
    {
        // ── Catégories avec parent (niveau 1 uniquement) ──────────────────────
        $rootCategories = Category::whereNotNull('parent_id')
            ->whereHas('parent', fn($q) => $q->whereNull('parent_id'))
            ->where('is_active', true)
            ->select('id', 'name', 'slug', 'image')
            ->orderBy('id')
            ->get()
            ->map(fn($cat) => [
                'id'    => $cat->id,
                'name'  => $cat->name,
                'slug'  => $cat->slug,
                'image' => $cat->image,
            ]);

        // ── Produits populaires ──────────────────────────────────────────────
        $popularProducts = Product::with(['category:id,name,slug', 'images', 'sizes'])
            ->where('is_active', true)
            ->where('is_featured', true)
            ->where(function ($q) {
                $q->where('stock_quantity', '>', 0)
                    ->orWhereHas('sizes', fn($s) => $s->where('stock_quantity', '>', 0));
            })
            ->select('id', 'category_id', 'name', 'slug', 'price', 'stock_quantity')
            ->limit(6)
            ->get()
            ->map(function ($product) {
                return [
                    'id'                => $product->id,
                    'name'              => $product->name,
                    'slug'              => $product->slug,
                    'price'             => $product->price,
                    'rating'            => rand(30, 50) / 10,
                    'reviews_count'     => rand(50, 3000),
                    'cart_count'        => rand(50, 500),
                    'cart_info'         => null,
                    'badge'             => null,
                    'has_free_shipping' => true,
                    'has_sizes'         => $product->sizes->isNotEmpty(),
                    'main_image'        => $product->images->where('is_main', true)->first()?->image_path
                        ?? $product->images->first()?->image_path
                        ?? null,
                ];
            });

        // ── Top catégories ───────────────────────────────────────────────────
        $categories = Category::where('is_active', true)
            ->whereHas('parent', function ($query) {
                $query->whereNull('parent_id');
            })
            ->with('children')
            ->latest('id')
            ->get();

        $topCategories = [];

        foreach ($categories as $category) {
            $categoryIds = $this->getCategoryWithDescendants($category);

            $productsCount = Product::whereIn('category_id', $categoryIds)
                ->where('is_active', true)
                ->where(function ($q) {
                    $q->where('stock_quantity', '>', 0)
                        ->orWhereHas('sizes', fn($s) => $s->where('stock_quantity', '>', 0));
                })
                ->count();

            if ($productsCount > 0) {
                $products = Product::with(['images', 'sizes'])
                    ->whereIn('category_id', $categoryIds)
                    ->where('is_active', true)
                    ->where(function ($q) {
                        $q->where('stock_quantity', '>', 0)
                            ->orWhereHas('sizes', fn($s) => $s->where('stock_quantity', '>', 0));
                    })
                    ->select('id', 'category_id', 'name', 'slug', 'price')
                    ->limit(6)
                    ->get()
                    ->map(function ($product) {
                        return [
                            'id'         => $product->id,
                            'name'       => $product->name,
                            'slug'       => $product->slug,
                            'price'      => $product->price,
                            'has_sizes'  => $product->sizes->isNotEmpty(),
                            'main_image' => $product->images->where('is_main', true)->first()?->image_path
                                ?? $product->images->first()?->image_path
                                ?? null,
                        ];
                    });

                $topCategories[] = [
                    'category' => [
                        'id'   => $category->id,
                        'name' => $category->name,
                        'slug' => $category->slug,
                    ],
                    'products' => $products,
                ];

                if (count($topCategories) >= 3) {
                    break;
                }
            }
        }

        // ── Catégories rectangulaires (niveau 1 uniquement, avec parent racine) ─
        $rectangleCategories = Category::whereNotNull('parent_id')
            ->whereHas('parent', fn($q) => $q->whereNull('parent_id'))
            ->where('is_active', true)
            ->select('id', 'name', 'slug', 'image')
            ->orderBy('id')
            ->limit(8)
            ->get()
            ->map(fn($cat) => [
                'id'    => $cat->id,
                'name'  => $cat->name,
                'slug'  => $cat->slug,
                'image' => $cat->image,
            ]);

        // ── Produits suggérés ────────────────────────────────────────────────
        $suggestedProducts = Product::with(['images', 'sizes'])
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('stock_quantity', '>', 0)
                    ->orWhereHas('sizes', fn($s) => $s->where('stock_quantity', '>', 0));
            })
            ->select('id', 'name', 'slug', 'price')
            ->inRandomOrder()
            ->limit(6)
            ->get()
            ->map(function ($product) {
                return [
                    'id'         => $product->id,
                    'name'       => $product->name,
                    'slug'       => $product->slug,
                    'price'      => $product->price,
                    'has_sizes'  => $product->sizes->isNotEmpty(),
                    'main_image' => $product->images->where('is_main', true)->first()?->image_path
                        ?? $product->images->first()?->image_path
                        ?? null,
                ];
            });

        return Inertia::render('Home', [
            'rootCategories'      => $rootCategories,
            'popularProducts'     => $popularProducts,
            'topCategories'       => $topCategories,
            'rectangleCategories' => $rectangleCategories,
            'suggestedProducts'   => $suggestedProducts,
        ]);
    }

    protected function getCategoryWithDescendants(Category $category): array
    {
        $ids = [$category->id];

        if ($category->relationLoaded('children') && $category->children->isNotEmpty()) {
            foreach ($category->children as $child) {
                $ids[] = $child->id;

                if (!$child->relationLoaded('children')) {
                    $child->load('children');
                }

                if ($child->children->isNotEmpty()) {
                    foreach ($child->children as $grandChild) {
                        $ids[] = $grandChild->id;
                    }
                }
            }
        }

        return $ids;
    }
}
