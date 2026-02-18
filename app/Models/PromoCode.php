<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PromoCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'type',
        'value',
        'min_purchase',
        'max_uses',
        'used_count',
        'start_date',
        'end_date',
        'is_active',
        'description'
    ];

    protected $casts = [
        'value' => 'float',
        'min_purchase' => 'float',
        'max_uses' => 'integer',
        'used_count' => 'integer',
        'is_active' => 'boolean',
        'start_date' => 'datetime',
        'end_date' => 'datetime',
    ];

    /**
     * Vérifie si le code promo est valide
     */
    public function isValid($cartTotal = null)
    {
        // Vérifier si le code est actif
        if (!$this->is_active) {
            return false;
        }

        // Vérifier la date de validité
        $now = now();
        if ($this->start_date && $now->lt($this->start_date)) {
            return false;
        }
        if ($this->end_date && $now->gt($this->end_date)) {
            return false;
        }

        // Vérifier le nombre d'utilisations
        if ($this->max_uses && $this->used_count >= $this->max_uses) {
            return false;
        }

        // Vérifier le montant minimum d'achat
        if ($cartTotal !== null && $this->min_purchase && $cartTotal < $this->min_purchase) {
            return false;
        }

        return true;
    }

    /**
     * Calcule le montant de la remise
     */
    public function calculateDiscount($cartTotal)
    {
        if (!$this->isValid($cartTotal)) {
            return 0;
        }

        if ($this->type === 'percentage') {
            return ($cartTotal * $this->value) / 100;
        } else {
            return min($this->value, $cartTotal); // Ne pas dépasser le montant total
        }
    }

    /**
     * Incrémente le compteur d'utilisation
     */
    public function incrementUsage()
    {
        $this->used_count++;
        $this->save();
    }
}
