<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\CommandeItem;
use App\Models\Product;
use App\Models\StatutCommande;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ClientOrderController extends Controller
{
    // =========================
    // Liste des commandes du client
    // =========================
    public function index()
    {
        $user = Auth::user();
        $client = $user->client;

        $orders = $client->commandes()
            ->with('statut')
            ->latest()
            ->get();

        return view('client.order.index', compact('orders'));
    }

    // =========================
    // Détails d’une commande
    // =========================
    public function show($orderId)
    {
        $user = Auth::user();
        $client = $user->client;

        $order = $client->commandes()
            ->where('id', $orderId)
            ->with([
                'items.product.mecheExtension',
                'items.product.produitCapillaire',
                'statut',
            ])
            ->firstOrFail();

        $this->authorize('view', $order);

        $items = $order->items;

        return view('client.order.show', compact('order', 'items'));
    }

    // =========================
    // Création de la commande depuis le panier
    // =========================
    public function store(Request $request)
    {
        $user = Auth::user();
        $client = $user->client;
        $cart = session()->get('cart', []);

        if (empty($cart)) {
            return redirect()->back()->with('error', 'Votre panier est vide.');
        }

        $normalizedCart = [];

        foreach ($cart as $item) {
            $quantity = (int) ($item['qty'] ?? 0);
            $productId = (int) ($item['id'] ?? 0);

            if ($quantity < 1) {
                return redirect()->back()->with('error', 'Une quantité du panier est invalide.');
            }
            if ($productId < 1) {
                return redirect()->back()->with('error', 'Un produit du panier est invalide.');
            }

            $normalizedCart[$productId] = ($normalizedCart[$productId] ?? 0) + $quantity;
        }

        try {
            $commande = DB::transaction(function () use ($client, $normalizedCart, $user) {
                $statut = StatutCommande::where('nom', 'en_attente')->firstOrFail();
                $stockService = app(StockService::class);
                $total = 0;

                $commande = Commande::create([
                    'reference' => 'CMD-'.Str::upper(Str::random(10)),
                    'client_id' => $client->id,
                    'statut_id' => $statut->id,
                    'total' => 0,
                ]);

                foreach ($normalizedCart as $productId => $quantity) {
                    $product = Product::query()->lockForUpdate()->findOrFail($productId);

                    if (! $product->actif) {
                        throw new \RuntimeException('Un produit du panier n’est plus disponible.');
                    }

                    $stockService->ensureAvailable($product, $quantity);

                    $price = (float) $product->prix_unitaire;
                    $subtotal = round($price * $quantity, 2);
                    $total += $subtotal;

                    CommandeItem::create([
                        'commande_id' => $commande->id,
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                        'price' => $price,
                        'subtotal' => $subtotal,
                    ]);

                    $stockService->move(
                        $product,
                        -$quantity,
                        'sale',
                        [
                            'reason' => 'Vente depuis le panier',
                            'reference' => $commande->reference,
                            'user_id' => $user->id,
                        ]
                    );
                }

                $commande->update(['total' => round($total, 2)]);
                session()->forget('cart');

                return $commande;
            });

            return redirect()
                ->route('client.orders.show', $commande->id)
                ->with('success', 'Commande créée avec succès.');
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->back()->with(
                'error',
                $exception instanceof \RuntimeException
                    ? $exception->getMessage()
                    : 'Erreur lors de la création de la commande.'
            );
        }
    }

    // =========================
    // Page de confirmation (optionnelle mais recommandée)
    // =========================
    public function confirmation($orderId)
    {
        $user = Auth::user();
        $client = $user->client;

        $order = $client->commandes()
            ->with('statutCommande')
            ->findOrFail($orderId);

        return view('client.order.confirmation', compact('order'));
    }
}
