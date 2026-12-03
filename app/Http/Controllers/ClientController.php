<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\StockService;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    // Page d’accueil client (6 derniers produits)
    public function home()
    {
        $products = Product::where('actif', true)
            ->with(['mecheExtension', 'produitCapillaire'])
            ->get();

        // Filtrer les produits avec stock >= 10 pour les mettre en vedette
        $highItems = collect($products)->filter(fn ($p) => $p->stockQuantity() >= 10);
        $items = $highItems->take(4);

        return view('client.homeClient', compact('items'));
    }

    // Catalogue complet
    public function listProducts()
    {
        $products = Product::where('actif', true)
            ->with(['mecheExtension', 'produitCapillaire'])
            ->get();

        return view('client.products.index', compact('products'));
    }

    // Détails d’un produit
    public function search(Request $request)
    {
        $query = trim((string) $request->input('q', ''));

        $products = Product::query()
            ->where('actif', true)
            ->with(['mecheExtension', 'produitCapillaire'])
            ->where(function ($builder) use ($query) {
                if ($query !== '') {
                    $builder->where('sku', 'like', "%{$query}%")
                        ->orWhere('categorie', 'like', "%{$query}%")
                        ->orWhereHas('mecheExtension', function ($detail) use ($query) {
                            $detail->where('marque', 'like', "%{$query}%")
                                ->orWhere('style', 'like', "%{$query}%")
                                ->orWhere('nature', 'like', "%{$query}%");
                        })
                        ->orWhereHas('produitCapillaire', function ($detail) use ($query) {
                            $detail->where('nom', 'like', "%{$query}%");
                        });
                }
            })
            ->paginate(12)
            ->withQueryString();

        return view('client.products.index', compact('products', 'query'));
    }

    public function listByCategory(string $categorie)
    {
        abort_unless(in_array($categorie, ['meche_extension', 'produit_capillaire'], true), 404);

        $products = Product::where('actif', true)
            ->where('categorie', $categorie)
            ->with(['mecheExtension', 'produitCapillaire'])
            ->get();

        return view('client.products.index', compact('products'));
    }

    public function showProduct(Product $product)
    {
        $product->load(['mecheExtension', 'produitCapillaire']);

        return view('client.products.show', compact('product'));
    }

    // Panier du client
    public function cart()
    {
        $cart = session()->get('cart', []);
        $total = collect($cart)->sum('subtotal');

        return view('client.cart', compact('cart', 'total'));
    }

    // Ajouter au panier
    public function addToCart($productId)
    {
        $product = Product::with(['mecheExtension', 'produitCapillaire'])->findOrFail($productId);

        // Vérifier si le produit est actif
        if (! $product->actif) {
            return redirect()->back()->with('error', 'Ce produit n’est plus disponible.');
        }

        $name = $product->categorie === 'produit_capillaire'
            ? $product->produitCapillaire->nom
            : $product->mecheExtension->style;

        $cart = session()->get('cart', []);

        if (isset($cart[$productId])) {
            $nextQuantity = $cart[$productId]['qty'] + 1;
            try {
                app(StockService::class)->ensureAvailable($product, $nextQuantity);
            } catch (\RuntimeException $exception) {
                return redirect()->back()->with('error', $exception->getMessage());
            }
            $cart[$productId]['qty'] = $nextQuantity;
        } else {
            try {
                app(StockService::class)->ensureAvailable($product, 1);
            } catch (\RuntimeException $exception) {
                return redirect()->back()->with('error', $exception->getMessage());
            }

            $cart[$productId] = [
                'id' => $product->id,
                'name' => $name,
                'price' => $product->prix_unitaire,
                'qty' => 1,
                'subtotal' => $product->prix_unitaire,
            ];
        }

        // Recalcul du sous-total
        $cart[$productId]['subtotal'] = $cart[$productId]['qty'] * $cart[$productId]['price'];

        session()->put('cart', $cart);

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'count' => collect(session('cart', []))->sum('qty'),
                'total' => array_sum(array_map(fn ($item) => $item['subtotal'], session('cart', []))),
                'items' => session('cart', []),
            ]);
        }

        return redirect()->back();
    }

    // Augmenter / diminuer la quantité dans le panier
    public function updateCart(Request $request, $productId)
    {
        $cart = session()->get('cart', []);

        if (isset($cart[$productId])) {
            $qty = (int) $request->validate(['qty' => 'required|integer|min:1'])['qty'];
            $product = Product::findOrFail($productId);

            try {
                app(StockService::class)->ensureAvailable($product, $qty);
            } catch (\RuntimeException $exception) {
                return redirect()->back()->with('error', $exception->getMessage());
            }

            $price = (float) $product->prix_unitaire;
            $cart[$productId]['price'] = $price;
            $cart[$productId]['qty'] = $qty;
            $cart[$productId]['subtotal'] = round($qty * $price, 2);
            session()->put('cart', $cart);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'itemSubtotal' => $cart[$productId]['subtotal'] ?? 0,
                'total' => collect($cart)->sum('subtotal'),
                'count' => collect($cart)->sum('qty'),
            ]);
        }

        return redirect()->back();
    }

    // Retirer du panier
    public function removeFromCart(Request $request, $productId)
    {
        $cart = session()->get('cart', []);

        if (isset($cart[$productId])) {
            unset($cart[$productId]);
            session()->put('cart', $cart);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'total' => collect($cart)->sum('subtotal'),
                'count' => collect($cart)->sum('qty'),
                'items' => $cart, // Pour mini-cart dynamique
            ]);
        }

        return redirect()->back();
    }
}
