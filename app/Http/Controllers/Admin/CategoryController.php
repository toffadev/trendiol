<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class CategoryController extends Controller
{
    public function index()
    {
        /*
         * On charge l'arbre complet sur 3 niveaux :
         *   Racines → Enfants → Petits-enfants
         *
         * withCount('children') sur chaque niveau
         * pour afficher les badges dans la vue.
         */
        $tree = Category::whereNull('parent_id')
            ->with([
                'childrenWithChildren' => function ($query) {
                    $query->withCount('children')->orderBy('name');
                },
            ])
            ->withCount('children')
            ->orderBy('name')
            ->get();

        /*
         * Liste plate pour le select "Catégorie parente" dans le formulaire.
         *
         * Règle métier :
         *   - Niveau 0 (racines)      → peuvent être parent d'un niveau 1
         *   - Niveau 1 (enfants)      → peuvent être parent d'un niveau 2
         *   - Niveau 2 (petits-enfants) → NE peuvent PAS être parents (3 niveaux max)
         *
         * On charge donc les catégories dont le niveau < 2,
         * c'est-à-dire celles qui n'ont pas elles-mêmes un parent qui a un parent.
         */
        $parentOptions = Category::whereDoesntHave('parent', function ($q) {
            $q->whereNotNull('parent_id');
        })
            ->orderByRaw('parent_id IS NULL DESC') // racines en premier
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id']);

        return Inertia::render('Categories', [
            'tree'          => $tree,
            'parentOptions' => $parentOptions,
        ]);
    }

    // ──────────────────────────────────────────────────────────────────────────

    public function store(Request $request)
    {
        Log::info('Store category - données reçues:', $request->all());

        $validated = $request->validate([
            'name'      => 'required|string|max:255',
            /*
             * Image obligatoire si c'est une racine (parent_id vide),
             * optionnelle si c'est un enfant.
             */
            'image'     => [
                empty($request->parent_id) ? 'required' : 'nullable',
                'image',
                'mimes:jpeg,png,jpg,gif,webp',
                'max:4096',
            ],
            'is_active' => 'required|in:0,1',
            'parent_id' => 'nullable|exists:categories,id',
        ]);

        try {
            $validated['is_active'] = (bool) $validated['is_active'];
            $validated['parent_id'] = $validated['parent_id'] ?: null;
            $validated['slug']      = $this->uniqueSlug($validated['name']);

            if ($request->hasFile('image')) {
                $path = $request->file('image')->store('categories', 'public');
                $validated['image'] = Storage::url($path);
            }

            $category = Category::create($validated);
            Log::info('Catégorie créée:', $category->toArray());

            return redirect()->back()->with('success', 'Catégorie créée avec succès.');
        } catch (\Exception $e) {
            Log::error('Erreur création catégorie:', [
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            if (isset($path)) {
                Storage::disk('public')->delete($path);
            }

            return redirect()->back()
                ->withErrors(['error' => 'Erreur : ' . $e->getMessage()])
                ->withInput();
        }
    }

    // ──────────────────────────────────────────────────────────────────────────

    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name'      => 'required|string|max:255',
            'image'     => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:8192',
            'is_active' => 'required|in:0,1',
            'parent_id' => 'nullable|exists:categories,id',
        ]);

        $newParentId = $validated['parent_id'] ?: null;

        // ── Protection anti-cycle ──────────────────────────────────────────
        if ($newParentId !== null) {

            // 1. Une catégorie ne peut pas être son propre parent
            if ($newParentId === $category->id) {
                return redirect()->back()
                    ->withErrors(['parent_id' => 'Une catégorie ne peut pas être son propre parent.'])
                    ->withInput();
            }

            // 2. On ne peut pas assigner un descendant comme parent (cycle)
            //    getAllDescendantIds() parcourt enfants + petits-enfants
            $category->load('children.children'); // s'assurer que les relations sont chargées
            if (in_array($newParentId, $category->getAllDescendantIds())) {
                return redirect()->back()
                    ->withErrors(['parent_id' => 'Impossible : cette catégorie est un descendant de la catégorie en cours.'])
                    ->withInput();
            }
        }

        $validated['is_active'] = (bool) $validated['is_active'];
        $validated['parent_id'] = $newParentId;
        $validated['slug']      = $this->uniqueSlug($validated['name'], $category->id);

        // ── Gestion image ──────────────────────────────────────────────────
        if ($request->hasFile('image')) {
            // Supprimer l'ancienne image
            if ($category->image) {
                Storage::disk('public')->delete(
                    str_replace('/storage/', '', $category->image)
                );
            }
            $path = $request->file('image')->store('categories', 'public');
            $validated['image'] = Storage::url($path);
        } else {
            // Conserver l'image existante (ne pas l'écraser avec null)
            unset($validated['image']);
        }

        $category->update($validated);

        return redirect()->back()->with('success', 'Catégorie mise à jour avec succès.');
    }

    // ──────────────────────────────────────────────────────────────────────────

    public function destroy(Category $category)
    {
        // Charger tous les descendants pour nettoyer leurs images
        $category->load('children.children');

        // Supprimer les images des petits-enfants
        foreach ($category->children as $child) {
            foreach ($child->children as $grandChild) {
                $this->deleteImage($grandChild->image);
            }
            $this->deleteImage($child->image);
        }

        // Supprimer l'image de la catégorie elle-même
        $this->deleteImage($category->image);

        // La suppression en cascade (cascadeOnDelete) gère les enregistrements BDD
        $category->delete();

        return redirect()->back()->with('success', 'Catégorie supprimée avec succès.');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Méthodes privées
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Génère un slug unique en ajoutant un suffixe numérique si nécessaire.
     * Ex : "robes" → "robes-2" si "robes" est déjà pris.
     */
    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $slug     = Str::slug($name);
        $original = $slug;
        $counter  = 2;

        while (
            Category::where('slug', $slug)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->exists()
        ) {
            $slug = $original . '-' . $counter++;
        }

        return $slug;
    }

    /**
     * Supprime une image du disque public.
     */
    private function deleteImage(?string $imageUrl): void
    {
        if ($imageUrl) {
            Storage::disk('public')->delete(
                str_replace('/storage/', '', $imageUrl)
            );
        }
    }
}
