<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use Inertia\Inertia;

class ProductDetailController extends Controller
{
    public function show(string $slug)
    {
        $product = Product::where('slug', $slug)
            ->where('is_active', true)
            ->with(['category.parent.parent', 'images', 'sizes'])
            ->firstOrFail();

        $hasSizes = $product->sizes->isNotEmpty();

        $productData = [
            'id'             => $product->id,
            'name'           => $product->name,
            'slug'           => $product->slug,
            'description'    => $product->description,
            'price'          => $product->price,
            'stock_quantity' => $hasSizes
                ? $product->sizes->sum('stock_quantity')
                : $product->stock_quantity,
            'sku'            => $product->sku,
            'is_featured'    => $product->is_featured,
            'rating'         => rand(30, 50) / 10,
            'reviews_count'  => rand(50, 3000),
            'has_sizes'      => $hasSizes,
            'sizes'          => $product->sizes->map(fn($s) => [
                'id'             => $s->id,
                'size'           => $s->size,
                'size_label'     => $s->size_label ?? $s->size,
                'stock_quantity' => $s->stock_quantity,
                'in_stock'       => $s->stock_quantity > 0,
            ])->values()->toArray(),
            'category' => [
                'id'   => $product->category->id,
                'name' => $product->category->name,
                'slug' => $product->category->slug,
            ],
            'images' => $product->images->map(fn($image) => [
                'id'      => $image->id,
                'path'    => $image->image_path,
                'is_main' => $image->is_main,
            ])->toArray(),
            'main_image' => $product->images->where('is_main', true)->first()?->image_path
                ?? $product->images->first()?->image_path
                ?? null,
        ];

        $similarProducts = Product::where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->with('images')
            ->inRandomOrder()
            ->limit(6)
            ->get()
            ->map(fn($p) => [
                'id'           => $p->id,
                'name'         => $p->name,
                'slug'         => $p->slug,
                'price'        => $p->price,
                'rating'       => rand(30, 50) / 10,
                'reviews_count' => rand(50, 3000),
                'main_image'   => $p->images->where('is_main', true)->first()?->image_path
                    ?? $p->images->first()?->image_path
                    ?? null,
            ]);

        $breadcrumb = $this->buildBreadcrumb($product->category, $product);

        return Inertia::render('ProductDetail', [
            'product'         => $productData,
            'similarProducts' => $similarProducts,
            'breadcrumb'      => $breadcrumb,
        ]);
    }

    protected function buildBreadcrumb(Category $category, Product $product): array
    {
        $breadcrumb = [
            ['label' => 'Home', 'url' => route('home')],
        ];

        if ($category->parent && $category->parent->parent) {
            $breadcrumb[] = ['label' => $category->parent->parent->name, 'url' => route('shop', ['category' => $category->parent->parent->slug])];
            $breadcrumb[] = ['label' => $category->parent->name,         'url' => route('shop', ['category' => $category->parent->slug])];
            $breadcrumb[] = ['label' => $category->name,                 'url' => route('shop', ['category' => $category->slug])];
        } elseif ($category->parent) {
            $breadcrumb[] = ['label' => $category->parent->name, 'url' => route('shop', ['category' => $category->parent->slug])];
            $breadcrumb[] = ['label' => $category->name,         'url' => route('shop', ['category' => $category->slug])];
        } else {
            $breadcrumb[] = ['label' => $category->name, 'url' => route('shop', ['category' => $category->slug])];
        }

        $breadcrumb[] = ['label' => $product->name, 'url' => null];

        return $breadcrumb;
    }
}
