<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ShopController extends Controller
{
    public function index(Request $request)
    {
        $categorySlug    = $request->get('category');
        $currentCategory = null;
        $categoryIds     = [];

        if ($categorySlug) {
            $currentCategory = Category::where('slug', $categorySlug)
                ->where('is_active', true)
                ->with(['parent.parent', 'children'])
                ->first();

            if ($currentCategory) {
                $categoryIds = $this->getCategoryWithDescendants($currentCategory);
            }
        }

        $query = Product::query()
            ->with(['category:id,name,slug', 'images', 'sizes'])
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('stock_quantity', '>', 0)
                    ->orWhereHas('sizes', fn($s) => $s->where('stock_quantity', '>', 0));
            });

        if (!empty($categoryIds)) {
            $query->whereIn('category_id', $categoryIds);
        }

        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('min_price')) {
            $query->where('price', '>=', $request->get('min_price'));
        }
        if ($request->filled('max_price')) {
            $query->where('price', '<=', $request->get('max_price'));
        }

        $sortBy = $request->get('sort', 'bestsellers');
        switch ($sortBy) {
            case 'price_asc':
                $query->orderBy('price', 'asc');
                break;
            case 'price_desc':
                $query->orderBy('price', 'desc');
                break;
            case 'newest':
                $query->latest('created_at');
                break;
            default:
                $query->orderBy('is_featured', 'desc')->latest('created_at');
                break;
        }

        $perPage  = 12;
        $products = $query->paginate($perPage)->withQueryString();

        $productsData = $products->getCollection()->map(function ($product) {
            return [
                'id'            => $product->id,
                'name'          => $product->name,
                'slug'          => $product->slug,
                'price'         => $product->price,
                'rating'        => rand(30, 50) / 10,
                'reviews_count' => rand(50, 3000),
                'cart_count'    => rand(50, 500),
                'is_featured'   => $product->is_featured,
                'has_sizes'     => $product->sizes->isNotEmpty(),
                'main_image'    => $product->images->where('is_main', true)->first()?->image_path
                    ?? $product->images->first()?->image_path
                    ?? null,
                'category'      => [
                    'id'   => $product->category->id,
                    'name' => $product->category->name,
                    'slug' => $product->category->slug,
                ],
            ];
        });

        $filterCategories = Category::where('is_active', true)
            ->whereNotNull('parent_id')
            ->with('parent')
            ->select('id', 'parent_id', 'name', 'slug')
            ->orderBy('name')
            ->get()
            ->map(fn($category) => [
                'id'          => $category->id,
                'name'        => $category->name,
                'slug'        => $category->slug,
                'parent_name' => $category->parent?->name,
            ]);

        $breadcrumb = $this->buildBreadcrumb($currentCategory);

        return Inertia::render('Shop', [
            'products' => [
                'data'         => $productsData,
                'current_page' => $products->currentPage(),
                'last_page'    => $products->lastPage(),
                'per_page'     => $products->perPage(),
                'total'        => $products->total(),
                'links'        => $products->links()->elements[0] ?? [],
            ],
            'currentCategory'  => $currentCategory ? [
                'id'   => $currentCategory->id,
                'name' => $currentCategory->name,
                'slug' => $currentCategory->slug,
            ] : null,
            'breadcrumb'       => $breadcrumb,
            'filterCategories' => $filterCategories,
            'filters'          => [
                'search'    => $request->get('search'),
                'category'  => $categorySlug,
                'min_price' => $request->get('min_price'),
                'max_price' => $request->get('max_price'),
                'sort'      => $sortBy,
            ],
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

    protected function buildBreadcrumb(?Category $category): array
    {
        if (!$category) {
            return [
                ['label' => 'Home', 'url' => route('home')],
                ['label' => 'Shop', 'url' => null],
            ];
        }

        $breadcrumb = [['label' => 'Home', 'url' => route('home')]];

        if ($category->parent && $category->parent->parent) {
            $breadcrumb[] = ['label' => $category->parent->parent->name, 'url' => route('shop', ['category' => $category->parent->parent->slug])];
            $breadcrumb[] = ['label' => $category->parent->name,         'url' => route('shop', ['category' => $category->parent->slug])];
            $breadcrumb[] = ['label' => $category->name,                 'url' => null];
        } elseif ($category->parent) {
            $breadcrumb[] = ['label' => $category->parent->name, 'url' => route('shop', ['category' => $category->parent->slug])];
            $breadcrumb[] = ['label' => $category->name,         'url' => null];
        } else {
            $breadcrumb[] = ['label' => $category->name, 'url' => null];
        }

        return $breadcrumb;
    }
}
