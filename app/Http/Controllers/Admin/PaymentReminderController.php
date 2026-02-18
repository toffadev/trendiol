<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Mail\PaymentReminderMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Carbon\Carbon;

class PaymentReminderController extends Controller
{
    /**
     * Afficher la page de relance des commandes impayées
     */
    public function index()
    {
        $pendingOrders = Order::with(['user', 'items.product'])
            ->where('status', 'pending')
            ->latest()
            ->get()
            ->map(function ($order) {
                return [
                    'id'           => $order->id,
                    'order_number' => $order->order_number,
                    'status'       => $order->status,
                    'total'        => $order->total,
                    'address'      => $order->address,
                    'city'         => $order->city,
                    'country'      => $order->country,
                    'created_at'   => $order->created_at->format('d/m/Y H:i'),
                    'hours_since'  => (int) $order->created_at->diffInHours(now()),
                    'user' => [
                        'id'     => $order->user->id,
                        'pseudo' => $order->user->pseudo,
                        'email'  => $order->user->email,
                    ],
                    'items_count'  => $order->items->count(),
                ];
            });

        $stats = [
            'total_pending'        => $pendingOrders->count(),
            'older_than_24h'       => $pendingOrders->where('hours_since', '>', 24)->count(),
            'older_than_48h'       => $pendingOrders->where('hours_since', '>', 48)->count(),
            'total_amount_pending' => $pendingOrders->sum('total'),
        ];

        return Inertia::render('PaymentReminders', [
            'pendingOrders' => $pendingOrders,
            'stats'         => $stats,
            'bankInfo'      => $this->getBankInfo(),
        ]);
    }

    /**
     * Envoyer les emails de relance pour les commandes sélectionnées
     */
    public function sendReminders(Request $request)
    {
        $validated = $request->validate([
            'order_ids'   => 'required|array|min:1',
            'order_ids.*' => 'integer|exists:orders,id',
        ]);

        $orders = Order::with(['user', 'items.product'])
            ->whereIn('id', $validated['order_ids'])
            ->where('status', 'pending')
            ->get();

        if ($orders->isEmpty()) {
            return back()->with('error', 'Aucune commande en attente trouvée pour les IDs sélectionnés.');
        }

        $sent    = 0;
        $failed  = 0;
        $bankInfo = $this->getBankInfo();

        foreach ($orders as $order) {
            try {
                Mail::to($order->user->email)
                    ->send(new PaymentReminderMail($order, $bankInfo));
                $sent++;
            } catch (\Exception $e) {
                \Log::error("Échec envoi relance commande #{$order->order_number} : " . $e->getMessage());
                $failed++;
            }
        }

        $message = "Relances envoyées : {$sent}";
        if ($failed > 0) {
            $message .= " | Échecs : {$failed}";
            return back()->with('warning', $message);
        }

        return back()->with('success', $message);
    }

    private function getBankInfo(): array
    {
        return [
            'bank_name'      => 'BSIC',
            'account_holder' => 'Trendiol SARL',
            'iban'           => 'FR76 XXXX XXXX XXXX XXXX XXXX XXX',
            'bic'            => 'XXXXXXXX',
        ];
    }
}
