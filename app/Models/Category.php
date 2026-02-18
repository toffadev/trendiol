<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'image',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ──────────────────────────────────────────
    // Relations
    // ──────────────────────────────────────────

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    // Charge les enfants ET leurs enfants (2 niveaux sous la racine = 3 niveaux total)
    public function childrenWithChildren(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')
            ->with('children');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    // ──────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────

    /**
     * Retourne tous les IDs descendants (enfants + petits-enfants)
     * pour la protection anti-cycle.
     */
    public function getAllDescendantIds(): array
    {
        $ids = [];

        foreach ($this->children as $child) {
            $ids[] = $child->id;
            // Récursion sur les enfants de l'enfant
            foreach ($child->children as $grandChild) {
                $ids[] = $grandChild->id;
            }
        }

        return $ids;
    }

    /**
     * Indique si la catégorie est une racine (niveau 0).
     */
    public function isRoot(): bool
    {
        return is_null($this->parent_id);
    }

    /**
     * Indique si la catégorie est au 2ème niveau (enfant direct d'une racine).
     */
    public function isFirstChild(): bool
    {
        return !is_null($this->parent_id) && is_null($this->parent?->parent_id);
    }
}
