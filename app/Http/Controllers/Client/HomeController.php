<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class HomeController extends Controller
{
    /**
     * Afficher la page d'accueil
     */
    public function index()
    {
        // Récupérer les produits populaires (produits avec le plus de vues ou featured)
        // Pour l'instant on prend les produits featured comme "populaires"
        $popularProducts = Product::with(['category:id,name,slug', 'images'])
            ->where('is_active', true)
            ->where('is_featured', true)
            ->where('stock_quantity', '>', 0)
            ->select('id', 'category_id', 'name', 'slug', 'price', 'stock_quantity')
            ->limit(6)
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'price' => $product->price,
                    'rating' => rand(30, 50) / 10, // Note aléatoire entre 3.0 et 5.0 (à remplacer par vraie note)
                    'reviews_count' => rand(50, 3000), // Nombre d'avis aléatoire (à remplacer par vrai compte)
                    'cart_count' => rand(50, 500), // Nombre de paniers aléatoire (à remplacer par vrai compte)
                    'cart_info' => null, // Pour affichage personnalisé comme "2k favorites in the last 24 hours"
                    'badge' => null, // Pour badges comme 'cotton'
                    'has_free_shipping' => true,
                    'main_image' => $product->images->where('is_main', true)->first()?->image_path
                        ?? $product->images->first()?->image_path
                        ?? null,
                ];
            });

        // Récupérer les 3 dernières catégories de niveau 1 UNIQUEMENT
        // (enfants directs des racines comme Vetement femme, Culote femme, Pantalon homme, etc.)
        $categories = Category::where('is_active', true)
            ->whereHas('parent', function ($query) {
                $query->whereNull('parent_id'); // Le parent doit être une racine (niveau 0)
            })
            ->with('children') // Charger les enfants (niveau 2) pour getCategoryWithDescendants
            ->latest('id')
            ->get();

        $topCategories = [];

        foreach ($categories as $category) {
            // Récupérer tous les IDs de catégories concernées (la catégorie + ses enfants)
            $categoryIds = $this->getCategoryWithDescendants($category);

            // Compter les produits disponibles pour cette catégorie et ses descendants
            $productsCount = Product::whereIn('category_id', $categoryIds)
                ->where('is_active', true)
                ->where('stock_quantity', '>', 0)
                ->count();

            // Si la catégorie a au moins 1 produit, on la prend
            if ($productsCount > 0) {
                // Récupérer les produits (max 6)
                $products = Product::with('images')
                    ->whereIn('category_id', $categoryIds)
                    ->where('is_active', true)
                    ->where('stock_quantity', '>', 0)
                    ->select('id', 'category_id', 'name', 'slug', 'price')
                    ->limit(6)
                    ->get()
                    ->map(function ($product) {
                        return [
                            'id' => $product->id,
                            'name' => $product->name,
                            'slug' => $product->slug,
                            'price' => $product->price,
                            'main_image' => $product->images->where('is_main', true)->first()?->image_path
                                ?? $product->images->first()?->image_path
                                ?? null,
                        ];
                    });

                $topCategories[] = [
                    'category' => [
                        'id' => $category->id,
                        'name' => $category->name,
                        'slug' => $category->slug,
                    ],
                    'products' => $products
                ];

                // Arrêter dès qu'on a 3 catégories
                if (count($topCategories) >= 3) {
                    break;
                }
            }
        }

        // Récupérer les produits suggérés (You may also be interested in)
        // Prendre des produits aléatoires ou les plus récents
        $suggestedProducts = Product::with('images')
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->select('id', 'name', 'slug', 'price')
            ->inRandomOrder()
            ->limit(6)
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'price' => $product->price,
                    'main_image' => $product->images->where('is_main', true)->first()?->image_path
                        ?? $product->images->first()?->image_path
                        ?? null,
                ];
            });

        //dd($popularProducts, $topCategories, $suggestedProducts);

        return Inertia::render('Home', [
            'popularProducts' => $popularProducts,
            'topCategories' => $topCategories,
            'suggestedProducts' => $suggestedProducts,
        ]);
    }

    /**
     * Récupérer l'ID de la catégorie + tous ses descendants
     * (pour inclure les produits des sous-catégories)
     * 
     * IMPORTANT: Cette méthode suppose que $category a déjà ses relations 'children' chargées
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
}
