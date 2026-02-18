<?php

namespace App\Http\Middleware;

use App\Models\Category;
use App\Models\Cart;
use App\Models\PromoCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $request->user() ? [
                    'id'    => $request->user()->id,
                    'name'  => $request->user()->name,
                    'email' => $request->user()->email,
                    'role'  => $request->user()->role,
                ] : null,
            ],

            'globalCategories' => fn() => $this->shouldShareGlobalData($request)
                ? Category::where('is_active', true)
                ->whereNull('parent_id')
                ->with([
                    'children' => fn($q) => $q->where('is_active', true)
                        ->select('id', 'parent_id', 'name', 'slug', 'image')
                        ->orderBy('name'),
                    'children.children' => fn($q) => $q->where('is_active', true)
                        ->select('id', 'parent_id', 'name', 'slug', 'image')
                        ->orderBy('name'),
                ])
                ->select('id', 'name', 'slug', 'image')
                ->orderBy('name')
                ->get()
                : [],

            'cartItemsCount'  => fn() => $this->getCartItemsCount($request),
            'favoritesCount'  => fn() => $this->getFavoritesCount($request),

            // ✅ LIGNE MANQUANTE — à ajouter ici
            'activePromoCode' => fn() => $this->getActivePromoCode($request),

            'flash' => [
                'success' => fn() => $request->session()->get('success'),
                'error'   => fn() => $request->session()->get('error'),
                'warning' => fn() => $request->session()->get('warning'),
                'info'    => fn() => $request->session()->get('info'),
            ],
        ]);
    }

    /**
     * Déterminer si on doit partager les données globales
     * (uniquement pour les pages client, pas pour l'admin)
     */
    protected function shouldShareGlobalData(Request $request): bool
    {
        // Ne pas partager pour les routes admin
        if ($request->is('admin/*')) {
            return false;
        }

        return true;
    }

    /**
     * Obtenir le nombre d'articles dans le panier
     * Récupère depuis la base de données (table carts)
     */
    protected function getCartItemsCount(Request $request): int
    {
        // Ne pas partager pour les routes admin
        if ($request->is('admin/*')) {
            return 0;
        }

        $userId = $request->user()?->id;
        $sessionId = Session::getId();

        // Compter les articles dans le panier
        $count = Cart::where(function ($query) use ($userId, $sessionId) {
            if ($userId) {
                $query->where('user_id', $userId);
            } else {
                $query->where('session_id', $sessionId);
            }
        })->sum('quantity');

        return $count ?? 0;
    }

    /**
     * Obtenir le nombre de favoris
     * À implémenter selon votre logique
     */
    protected function getFavoritesCount(Request $request): int
    {

        if ($request->user()) {
            // return $request->user()->favorites()->count();
        }

        return 0;
    }

    /**
     * ✅ NOUVEAU
     * Retourne le meilleur code promo actuellement valide, ou null.
     * Priorité : pourcentage > montant fixe, puis meilleure valeur.
     * Évaluation paresseuse (fn()) = 0 requête SQL si la prop n'est pas lue.
     */
    protected function getActivePromoCode(Request $request): ?array
    {
        if ($request->is('admin/*')) return null;

        $promo = PromoCode::where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('start_date')->orWhere('start_date', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', now());
            })
            ->where(function ($q) {
                $q->whereNull('max_uses')->orWhereColumn('used_count', '<', 'max_uses');
            })
            ->orderByRaw("CASE WHEN type = 'percentage' THEN 0 ELSE 1 END ASC")
            ->orderBy('value', 'desc')
            ->select('code', 'type', 'value', 'min_purchase', 'end_date')
            ->first();

        if (!$promo) return null;

        return [
            'code'         => $promo->code,
            'type'         => $promo->type,
            'value'        => $promo->value,
            'min_purchase' => $promo->min_purchase,
            'end_date'     => $promo->end_date?->toISOString(),
        ];
    }
}
