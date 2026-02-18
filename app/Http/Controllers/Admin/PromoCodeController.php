<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromoCode;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class PromoCodeController extends Controller
{
    /**
     * Affiche la liste des codes promo
     */
    public function index()
    {
        $promoCodes = PromoCode::latest()->get();

        return Inertia::render('PromoCodes', [
            'promoCodes' => $promoCodes
        ]);
    }

    /**
     * Enregistre un nouveau code promo
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:promo_codes,code',
            'type' => 'required|string|in:percentage,fixed',
            'value' => 'required|numeric|min:0',
            'min_purchase' => 'nullable|numeric|min:0',
            'max_uses' => 'nullable|integer|min:0',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'is_active' => 'boolean',
            'description' => 'nullable|string'
        ]);

        try {
            // Créer le code promo
            PromoCode::create($validated);

            return redirect()->back()->with('success', 'Code promo créé avec succès');
        } catch (\Exception $e) {
            Log::error('Erreur lors de la création du code promo:', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()
                ->withErrors(['error' => 'Une erreur est survenue lors de la création du code promo: ' . $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Met à jour un code promo existant
     */
    public function update(Request $request, PromoCode $promoCode)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:promo_codes,code,' . $promoCode->id,
            'type' => 'required|string|in:percentage,fixed',
            'value' => 'required|numeric|min:0',
            'min_purchase' => 'nullable|numeric|min:0',
            'max_uses' => 'nullable|integer|min:0',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'is_active' => 'boolean',
            'description' => 'nullable|string'
        ]);

        try {
            $promoCode->update($validated);

            return redirect()->back()->with('success', 'Code promo mis à jour avec succès');
        } catch (\Exception $e) {
            Log::error('Erreur lors de la mise à jour du code promo:', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()
                ->withErrors(['error' => 'Une erreur est survenue lors de la mise à jour du code promo: ' . $e->getMessage()])
                ->withInput();
        }
    }

    /**
     * Supprime un code promo
     */
    public function destroy(PromoCode $promoCode)
    {
        try {
            $promoCode->delete();
            return redirect()->back()->with('success', 'Code promo supprimé avec succès');
        } catch (\Exception $e) {
            Log::error('Erreur lors de la suppression du code promo:', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()
                ->withErrors(['error' => 'Une erreur est survenue lors de la suppression du code promo: ' . $e->getMessage()]);
        }
    }
}
