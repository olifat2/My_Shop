<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use Illuminate\Http\Request;
use App\Models\StatutCommande;
use App\Models\Product;
use App\Services\StockService;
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
            $order = Commande::query()->with('items')->lockForUpdate()->findOrFail($orderId);
            $newStatus = StatutCommande::findOrFail($validated['status']);
            $currentStatus = $order->statut;

            if ($currentStatus && $currentStatus->nom === 'annulee' && $newStatus->nom === 'annulee') {
                return;
            }

            $order->statut_id = $newStatus->id;
            $order->save();

            if ($newStatus->nom === 'annulee' && (!$currentStatus || $currentStatus->nom !== 'annulee')) {
                $stockService = app(StockService::class);

                foreach ($order->items as $item) {
                    $product = Product::query()->lockForUpdate()->findOrFail($item->product_id);
                    $stockService->move(
                        $product,
                        (int) $item->quantity,
                        'cancel_sale',
                        [
                            'reason' => 'Annulation de la commande',
                            'reference' => $order->reference,
                            'user_id' => auth()->id(),
                        ]
                    );
                }
            }
        });

        return redirect()->back()->with('success', 'Statut de la commande mis à jour.');
    }
}
