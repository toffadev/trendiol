<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class AccountController extends Controller
{
    /**
     * Afficher la page compte utilisateur
     */
    public function index()
    {
        $user = auth()->user();

        // Charger les commandes avec leurs items et produits
        $user->load(['orders.items.product.images']);

        // Formater les données utilisateur
        $userData = [
            'id' => $user->id,
            'pseudo' => $user->pseudo,
            'email' => $user->email,
            'memberSince' => $user->created_at->format('F Y'),
            'avatar' => $user->avatar_url,
        ];

        // Formater les commandes
        $orders = $user->orders()
            ->with(['items.product.images'])
            ->latest()
            ->get()
            ->map(function ($order) {
                $firstProduct = $order->items->first()?->product;

                return [
                    'id' => $order->order_number,
                    'date' => $order->created_at->format('Y-m-d'),
                    'status' => $order->status, // ✅ Utiliser directement le statut DB
                    'status_label' => $this->getOrderStatusLabel($order->status), // ✅ Label pour l'affichage
                    'total' => $order->total,
                    'items' => $order->items->count(),
                    'payment_method' => $order->payment_method,
                    'address' => $order->address,
                    'city' => $order->city,
                    'country' => $order->country,
                    'postal_code' => $order->postal_code,
                    'image' => $firstProduct?->images->where('is_main', true)->first()?->image_path
                        ?? $firstProduct?->images->first()?->image_path
                        ?? 'https://via.placeholder.com/100x100?text=No+Image',
                ];
            });

        return Inertia::render('Account', [
            'user' => $userData,
            'orders' => $orders,
        ]);
    }

    /**
     * Mettre à jour le profil utilisateur
     */
    public function updateProfile(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'pseudo' => 'required|string|max:255|unique:users,pseudo,' . $user->id,
            'email' => 'required|email|unique:users,email,' . $user->id,
        ]);

        $user->update($validated);

        return back()->with('success', 'Profile updated successfully!');
    }

    /**
     * Changer le mot de passe
     */
    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required',
            'password' => 'required|confirmed|min:8',
        ]);

        $user = auth()->user();

        // Vérifier le mot de passe actuel
        if (!Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Password updated successfully!');
    }

    /**
     * Obtenir le label d'affichage pour un statut de commande
     * 
     * @param string $status Le statut en base de données
     * @return string Le label à afficher
     */
    protected function getOrderStatusLabel(string $status): string
    {
        $labels = [
            'pending' => 'Pending Payment',
            'processing' => 'Processing',
            'completed' => 'Delivered',
            'cancelled' => 'Cancelled',
        ];

        return $labels[$status] ?? 'Processing';
    }
}
