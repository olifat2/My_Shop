<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\Product;
use App\Models\StatutCommande;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminOrderController extends Controller
{
    // Liste de toutes les commandes
    public function index()
    {
        $orders = Commande::with('client.user', 'statut')->latest()->get();

        return view('admin.order.index', compact('orders'));
    }

    // Détails d’une commande
    public function show($orderId)
    {
        $order = Commande::with('client.user', 'items.product.mecheExtension', 'items.product.produitCapillaire', 'statut')->findOrFail($orderId);
        $statuts = StatutCommande::all();

        return view('admin.order.show', compact('order', 'statuts'));
    }

    // Mise à jour du statut
    public function updateStatus(Request $request, $orderId)
    {
        $validated = $request->validate([
            'status' => 'required|exists:statut_commandes,id',
        ]);

        DB::transaction(function () use ($validated, $orderId) {
            $order = Commande::query()->with(['items', 'statut'])->lockForUpdate()->findOrFail($orderId);
            $newStatus = StatutCommande::findOrFail($validated['status']);
            $currentStatus = $order->statut;
            $stockService = app(StockService::class);

            $allowedStatuses = ['en_attente', 'payee', 'livree', 'annulee'];
            if (! in_array($newStatus->nom, $allowedStatuses, true)) {
                throw new \RuntimeException('Statut de commande invalide.');
            }

            if ($currentStatus && $currentStatus->nom === $newStatus->nom) {
                return;
            }

            if ($newStatus->nom === 'annulee' && ! $order->stock_released) {
                foreach ($order->items as $item) {
                    $product = Product::query()->lockForUpdate()->findOrFail($item->product_id);
                    $stockService->move(
                        $product,
                        (int) $item->quantity,
                        'cancel_sale',
                        [
                            'reason' => 'Annulation de la commande',
                            'reference' => $order->reference.'-cancel-'.($order->stock_state_version + 1),
                            'user_id' => auth()->id(),
                        ]
                    );
                }

                $order->stock_released = true;
                $order->stock_state_version++;
            }

            if ($newStatus->nom !== 'annulee' && $order->stock_released) {
                foreach ($order->items as $item) {
                    $product = Product::query()->lockForUpdate()->findOrFail($item->product_id);
                    $stockService->move(
                        $product,
                        -(int) $item->quantity,
                        'sale',
                        [
                            'reason' => 'Réactivation de la commande',
                            'reference' => $order->reference.'-reactivate-'.($order->stock_state_version + 1),
                            'user_id' => auth()->id(),
                        ]
                    );
                }

                $order->stock_released = false;
                $order->stock_state_version++;
            }

            $order->statut_id = $newStatus->id;
            $order->save();
        });

        return redirect()->back()->with('success', 'Statut de la commande mis à jour.');
    }
}
