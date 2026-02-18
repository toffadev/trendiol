<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ShopController extends Controller
{
    /**
     * Afficher la page boutique avec filtres
     */
    public function index(Request $request)
    {
        // Récupérer la catégorie depuis l'URL (slug)
        $categorySlug = $request->get('category');
        $currentCategory = null;
        $categoryIds = [];

        if ($categorySlug) {
            $currentCategory = Category::where('slug', $categorySlug)
                ->where('is_active', true)
                ->with(['parent.parent', 'children']) // Pour le breadcrumb et les descendants
                ->first();

            if ($currentCategory) {
                // Récupérer tous les IDs (catégorie + descendants)
                $categoryIds = $this->getCategoryWithDescendants($currentCategory);
            }
        }

        // Construction de la requête produits
        $query = Product::query()
            ->with(['category:id,name,slug', 'images'])
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0);

        // Filtrer par catégorie si présente
        if (!empty($categoryIds)) {
            $query->whereIn('category_id', $categoryIds);
        }

        // Filtrer par recherche
        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filtrer par prix
        if ($request->filled('min_price')) {
            $query->where('price', '>=', $request->get('min_price'));
        }
        if ($request->filled('max_price')) {
            $query->where('price', '<=', $request->get('max_price'));
        }

        // Tri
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
            case 'bestsellers':
            default:
                // Pour l'instant, on trie par featured puis par created_at
                $query->orderBy('is_featured', 'desc')->latest('created_at');
                break;
        }

        // Pagination
        $perPage = 12; // 12 produits par page (3x4 ou 2x6)
        $products = $query->paginate($perPage)->withQueryString();

        // Mapper les produits
        $productsData = $products->getCollection()->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'price' => $product->price,
                'rating' => rand(30, 50) / 10, // À remplacer par vraie note
                'reviews_count' => rand(50, 3000), // À remplacer par vrai compte
                'cart_count' => rand(50, 500), // À remplacer par vrai compte
                'is_featured' => $product->is_featured,
                'main_image' => $product->images->where('is_main', true)->first()?->image_path
                    ?? $product->images->first()?->image_path
                    ?? null,
                'category' => [
                    'id' => $product->category->id,
                    'name' => $product->category->name,
                    'slug' => $product->category->slug,
                ],
            ];
        });

        // Récupérer les catégories pour les filtres
        // On prend les catégories de niveau 1 et 2 uniquement
        $filterCategories = Category::where('is_active', true)
            ->whereNotNull('parent_id') // Exclure les racines
            ->with('parent')
            ->select('id', 'parent_id', 'name', 'slug')
            ->orderBy('name')
            ->get()
            ->map(function ($category) {
                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'parent_name' => $category->parent?->name,
                ];
            });

        // Construire le breadcrumb
        $breadcrumb = $this->buildBreadcrumb($currentCategory);

        return Inertia::render('Shop', [
            'products' => [
                'data' => $productsData,
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
                'links' => $products->links()->elements[0] ?? [],
            ],
            'currentCategory' => $currentCategory ? [
                'id' => $currentCategory->id,
                'name' => $currentCategory->name,
                'slug' => $currentCategory->slug,
            ] : null,
            'breadcrumb' => $breadcrumb,
            'filterCategories' => $filterCategories,
            'filters' => [
                'search' => $request->get('search'),
                'category' => $categorySlug,
                'min_price' => $request->get('min_price'),
                'max_price' => $request->get('max_price'),
                'sort' => $sortBy,
            ],
        ]);
    }

    /**
     * Récupérer l'ID de la catégorie + tous ses descendants
     */
    protected function getCategoryWithDescendants(Category $category): array
    {
        $ids = [$category->id];

        // Si la catégorie a des enfants déjà chargés
        if ($category->relationLoaded('children') && $category->children->isNotEmpty()) {
            foreach ($category->children as $child) {
                $ids[] = $child->id;

                // Charger les petits-enfants si nécessaire
                if (!$child->relationLoaded('children')) {
                    $child->load('children');
                }

                // Si l'enfant a lui-même des enfants (petits-enfants)
                if ($child->children->isNotEmpty()) {
                    foreach ($child->children as $grandChild) {
                        $ids[] = $grandChild->id;
                    }
                }
            }
        }

        return $ids;
    }

    /**
     * Construire le fil d'Ariane (breadcrumb)
     */
    protected function buildBreadcrumb(?Category $category): array
    {
        if (!$category) {
            return [
                ['label' => 'Home', 'url' => route('home')],
                ['label' => 'Shop', 'url' => null],
            ];
        }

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
                'url' => null,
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
                'url' => null,
            ];
        }
        // Catégorie racine (niveau 0)
        else {
            $breadcrumb[] = [
                'label' => $category->name,
                'url' => null,
            ];
        }

        return $breadcrumb;
    }
}
