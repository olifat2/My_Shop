<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Product;
use App\Models\User;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $totalProducts = Product::where('actif', true)->count();
        $totalClients = User::where('role', 'client')->count();
        $totalOrders = Commande::count();

        $orders = Commande::query()->select(['id', 'total', 'created_at'])->get();
        $recentOrders = Commande::query()
            ->with(['client.user', 'statut'])
            ->latest()
            ->limit(5)
            ->get();

        $latestProductsMeche = $this->latestProductsByCategory('meche_extension');
        $latestProductsCapillaire = $this->latestProductsByCategory('produit_capillaire');

        $items = Product::query()
            ->where('actif', true)
            ->with(['mecheExtension', 'produitCapillaire'])
            ->withSum('stockMovements', 'quantity')
            ->get()
            ->filter(fn (Product $product) => (int) ($product->stock_movements_sum_quantity ?? 0) <= (int) $product->stock_minimum
            )
            ->sortBy(fn (Product $product) => (int) ($product->stock_movements_sum_quantity ?? 0))
            ->take(6)
            ->values();

        return view('admin.dashboard', compact(
            'totalProducts',
            'totalClients',
            'totalOrders',
            'orders',
            'recentOrders',
            'latestProductsMeche',
            'latestProductsCapillaire',
            'items'
        ));
    }

    /**
     * Récupère les derniers produits par catégorie
     */
    private function latestProductsByCategory(string $category)
    {
        return Product::where('categorie', $category)
            ->where('actif', true)
            ->with(['mecheExtension', 'produitCapillaire'])
            ->withSum('stockMovements', 'quantity')
            ->latest()
            ->limit(5)
            ->get();
    }
}
