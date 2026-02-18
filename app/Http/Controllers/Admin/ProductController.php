<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class ProductController extends Controller
{
    public function index()
    {

        $products = Product::with(['category.parent.parent', 'images', 'sizes'])
            ->orderBy('created_at', 'desc')
            ->get();

        /*
         * Catégories assignables aux produits = niveau 1 et niveau 2 uniquement
         * (pas les racines, c'est-à-dire pas celles qui n'ont pas de parent)
         *
         * On charge aussi parent.parent pour construire le chemin complet
         * dans la vue : "Femmes > Vêtements" ou "Femmes > Vêtements > Robes"
         */
        $categories = Category::whereNotNull('parent_id')
            ->where('is_active', true)
            ->with('parent.parent')
            ->orderBy('name')
            ->get()
            ->map(function ($category) {
                // Construire le chemin lisible selon le niveau
                // Niveau 1 : Parent > Moi
                // Niveau 2 : Grand-parent > Parent > Moi
                $path = collect();

                if ($category->parent?->parent) {
                    $path->push($category->parent->parent->name);
                }
                if ($category->parent) {
                    $path->push($category->parent->name);
                }
                $path->push($category->name);

                return [
                    'id'         => $category->id,
                    'name'       => $category->name,
                    'path'       => $path->implode(' > '),
                    'depth'      => $category->parent?->parent ? 2 : 1,
                    'parent_id'  => $category->parent_id,
                    'parent_name' => $category->parent?->name,
                ];
            })
            ->sortBy('path')
            ->values();

        /*
         * Pour le filtre, on envoie aussi les racines
         * (choisir "Femmes" filtre tous les produits de ses enfants/petits-enfants)
         */
        $filterCategories = Category::whereNull('parent_id')
            ->where('is_active', true)
            ->with([
                'children' => fn($q) => $q->select('id', 'parent_id', 'name'),
                'children.children' => fn($q) => $q->select('id', 'parent_id', 'name'),
            ])
            ->orderBy('name')
            ->get(['id', 'parent_id', 'name']);

        return Inertia::render('Products', [
            'products'         => $products,
            'categories'       => $categories,        // Pour le formulaire (niveau 1 et 2)
            'filterCategories' => $filterCategories,  // Pour le filtre (toutes les racines avec enfants)
        ]);
    }

    // ──────────────────────────────────────────────────────────────────────

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id'    => [
                'required',
                'exists:categories,id',
                function ($attribute, $value, $fail) {
                    $category = Category::find($value);
                    if ($category && is_null($category->parent_id)) {
                        $fail('Un produit ne peut pas être assigné à une catégorie racine.');
                    }
                },
            ],
            'name'           => 'required|string|max:255',
            'description'    => 'required|string',
            'price'          => 'required|numeric|min:0',
            'stock_quantity' => 'required|integer|min:0',
            'sku'            => 'required|string|unique:products,sku|max:100',
            'is_featured'    => 'boolean',
            'is_active'      => 'boolean',
            'images'         => 'required|array|min:1',
            'images.*'       => 'image|mimes:jpeg,png,jpg,gif,webp|max:8192',
            // ── Tailles ──────────────────────────────────────────────────────
            'sizes'              => 'nullable|array',
            'sizes.*.size'       => 'required_with:sizes|string|max:20',
            'sizes.*.stock_quantity' => 'required_with:sizes|integer|min:0',
            // ─────────────────────────────────────────────────────────────────
        ]);

        try {
            $validated['slug']        = $this->uniqueSlug($validated['name']);
            $validated['is_featured'] = (bool) ($validated['is_featured'] ?? false);
            $validated['is_active']   = (bool) ($validated['is_active']   ?? true);

            $product = Product::create($validated);

            // ── Enregistrer les tailles ───────────────────────────────────────
            if (!empty($validated['sizes'])) {
                foreach ($validated['sizes'] as $index => $sizeData) {
                    if (!empty($sizeData['size'])) {
                        $product->sizes()->create([
                            'size'           => $sizeData['size'],
                            'size_label'     => $sizeData['size'] ?? null,
                            'stock_quantity' => $sizeData['stock_quantity'] ?? 0,
                            'sort_order'     => $index,
                        ]);
                    }
                }
            }
            // ─────────────────────────────────────────────────────────────────

            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $index => $image) {
                    $path = $image->store('products', 'public');
                    $product->images()->create([
                        'image_path' => Storage::url($path),
                        'is_main'    => $index === 0,
                    ]);
                }
            }

            return redirect()->back()->with('success', 'Produit créé avec succès.');
        } catch (\Exception $e) {
            Log::error('Erreur création produit:', ['message' => $e->getMessage()]);
            return redirect()->back()
                ->withErrors(['error' => 'Erreur : ' . $e->getMessage()])
                ->withInput();
        }
    }

    // ──────────────────────────────────────────────────────────────────────

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'category_id'    => [
                'required',
                'exists:categories,id',
                function ($attribute, $value, $fail) {
                    $category = Category::find($value);
                    if ($category && is_null($category->parent_id)) {
                        $fail('Un produit ne peut pas être assigné à une catégorie racine.');
                    }
                },
            ],
            'name'           => 'required|string|max:255',
            'description'    => 'required|string',
            'price'          => 'required|numeric|min:0',
            'stock_quantity' => 'required|integer|min:0',
            'sku'            => 'required|string|max:100|unique:products,sku,' . $product->id,
            'is_featured'    => 'boolean',
            'is_active'      => 'boolean',
            'images'         => 'nullable|array',
            'images.*'       => 'image|mimes:jpeg,png,jpg,gif,webp|max:8192',
            'delete_images'  => 'nullable|array',
            'delete_images.*' => 'integer|exists:product_images,id',
            // ── Tailles ──────────────────────────────────────────────────────
            'sizes'                  => 'nullable|array',
            'sizes.*.size'           => 'required_with:sizes|string|max:20',
            'sizes.*.stock_quantity' => 'required_with:sizes|integer|min:0',
            // ─────────────────────────────────────────────────────────────────
        ]);

        try {
            $validated['slug']        = $this->uniqueSlug($validated['name'], $product->id);
            $validated['is_featured'] = (bool) ($validated['is_featured'] ?? false);
            $validated['is_active']   = (bool) ($validated['is_active']   ?? true);

            $product->update($validated);

            // ── Synchroniser les tailles ──────────────────────────────────────
            // On supprime toutes les tailles existantes et on recrée
            // (approche simple et fiable pour un formulaire admin)
            $product->sizes()->delete();

            if (!empty($validated['sizes'])) {
                foreach ($validated['sizes'] as $index => $sizeData) {
                    if (!empty($sizeData['size'])) {
                        $product->sizes()->create([
                            'size'           => $sizeData['size'],
                            'size_label'     => $sizeData['size'] ?? null,
                            'stock_quantity' => $sizeData['stock_quantity'] ?? 0,
                            'sort_order'     => $index,
                        ]);
                    }
                }
            }
            // ─────────────────────────────────────────────────────────────────

            if (!empty($validated['delete_images'])) {
                $imagesToDelete = $product->images()->whereIn('id', $validated['delete_images'])->get();
                foreach ($imagesToDelete as $img) {
                    Storage::disk('public')->delete(str_replace('/storage/', '', $img->image_path));
                    $img->delete();
                }
                if (!$product->images()->where('is_main', true)->exists()) {
                    $product->images()->first()?->update(['is_main' => true]);
                }
            }

            if ($request->hasFile('images')) {
                $hasMain = $product->images()->where('is_main', true)->exists();
                foreach ($request->file('images') as $index => $image) {
                    $path = $image->store('products', 'public');
                    $product->images()->create([
                        'image_path' => Storage::url($path),
                        'is_main'    => !$hasMain && $index === 0,
                    ]);
                    $hasMain = true;
                }
            }

            return redirect()->back()->with('success', 'Produit mis à jour avec succès.');
        } catch (\Exception $e) {
            Log::error('Erreur mise à jour produit:', ['message' => $e->getMessage()]);
            return redirect()->back()
                ->withErrors(['error' => 'Erreur : ' . $e->getMessage()])
                ->withInput();
        }
    }

    // ──────────────────────────────────────────────────────────────────────

    public function destroy(Product $product)
    {
        try {
            // Supprimer toutes les images du disque
            foreach ($product->images as $image) {
                Storage::disk('public')->delete(
                    str_replace('/storage/', '', $image->image_path)
                );
            }

            $product->delete();

            return redirect()->back()->with('success', 'Produit supprimé avec succès.');
        } catch (\Exception $e) {
            Log::error('Erreur suppression produit:', [
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            return redirect()->back()
                ->withErrors(['error' => 'Erreur : ' . $e->getMessage()]);
        }
    }

    // ──────────────────────────────────────────────────────────────────────
    // Méthodes privées
    // ──────────────────────────────────────────────────────────────────────

    /**
     * Slug unique avec suffixe numérique si nécessaire.
     */
    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $slug     = Str::slug($name);
        $original = $slug;
        $counter  = 2;

        while (
            Product::where('slug', $slug)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->exists()
        ) {
            $slug = $original . '-' . $counter++;
        }

        return $slug;
    }
}
