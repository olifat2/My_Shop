<?php

namespace App\Http\Controllers;

use App\Models\Effets;
use App\Models\Meche_Extension;
use App\Models\Nature_Actions;
use App\Models\Product;
use App\Models\Produit_Capillaire;
use App\Models\Stock;
use App\Models\Technique_Pose;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminProductController extends Controller
{
    /**
     * Afficher la liste des produits.
     */
    public function index()
    {
        $products = Product::with(['mecheExtension', 'produitCapillaire'])->get();
        return view('admin.products.index', compact('products'));
    }

    /**
     * Afficher le formulaire d'ajout d'un produit
     */
    public function create()
    {
        $techniques = Technique_Pose::all();
        $effets = Effets::all();
        $natures = Nature_Actions::all();
        return view('admin.products.create', compact('techniques', 'effets', 'natures'));
    }

    /**
     * Enregistrer un nouveau produit
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'categorie' => 'required|string|in:meche_extension,produit_capillaire',
            'sku' => 'nullable|string|max:100|unique:products,sku',
            'poids' => 'required|numeric|min:0',
            'prix_achat' => 'required|numeric|min:0',
            'prix_unitaire' => 'required|numeric|min:0',
            'stock_minimum' => 'required|integer|min:0',
            'quantite' => 'required|integer|min:0',
            'actif' => 'nullable|boolean',
        ]);

        DB::transaction(function () use ($request, $validated) {
            $product = Product::create([
                'categorie' => $validated['categorie'],
                'sku' => $validated['sku'] ?? null,
                'poids' => $validated['poids'],
                'prix_achat' => $validated['prix_achat'],
                'prix_unitaire' => $validated['prix_unitaire'],
                'stock_minimum' => $validated['stock_minimum'],
                'actif' => $request->boolean('actif'),
            ]);

            if ($validated['categorie'] === 'meche_extension') {
                Meche_Extension::create([
                    'product_id' => $product->id,
                    'nature' => $request->input('nature'),
                    'marque' => $request->input('marque'),
                    'style' => $request->input('style'),
                    'height' => $request->input('height'),
                    'pcs' => $request->input('pcs'),
                    'technique_pose_id' => $request->input('technique_pose_id'),
                ]);
            } else {
                Produit_Capillaire::create([
                    'product_id' => $product->id,
                    'nom' => $request->input('nom'),
                    'volume' => $request->input('volume'),
                    'effet_id' => $request->input('effet_id'),
                    'nature_action_id' => $request->input('nature_action_id'),
                ]);
            }

            if ((int) $validated['quantite'] > 0) {
                app(StockService::class)->move(
                    $product,
                    (int) $validated['quantite'],
                    'initial',
                    ['reason' => 'Stock initial', 'user_id' => auth()->id()]
                );
            }
        });

        return redirect()->route('admin.products.index')->with('success', 'Produit ajouté avec succès.');
    }

    /**
     * Afficher un produit
     */
    public function show(Product $product)
    {
        $product->load(['mecheExtension', 'produitCapillaire']);
        return view('admin.products.show', compact('product'));
    }

    /**
     * Afficher le formulaire d’édition
     */
    public function edit(Product $product)
    {
        $product->load(['mecheExtension', 'produitCapillaire']);
        return view('admin.products.edit', compact('product'));
    }

    /**
     * Mettre à jour un produit
     */
    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'sku' => 'nullable|string|max:100|unique:products,sku,' . $product->id,
            'poids' => 'required|numeric|min:0',
            'prix_achat' => 'nullable|numeric|min:0',
            'prix_unitaire' => 'required|numeric|min:0',
            'stock_minimum' => 'nullable|integer|min:0',
            'quantite' => 'required|integer|min:0',
            'actif' => 'nullable|boolean',
        ]);

        DB::transaction(function () use ($request, $product, $validated) {
            $product->update([
                'sku' => $validated['sku'] ?? null,
                'poids' => $validated['poids'],
                'prix_achat' => $validated['prix_achat'] ?? $product->prix_achat,
                'prix_unitaire' => $validated['prix_unitaire'],
                'stock_minimum' => $validated['stock_minimum'] ?? $product->stock_minimum,
                'actif' => $request->boolean('actif'),
            ]);

            if ($product->categorie === 'meche_extension') {
                $product->mecheExtension()->updateOrCreate(
                    ['product_id' => $product->id],
                    $request->only(['nature', 'marque', 'style', 'pcs', 'height', 'technique_pose_id'])
                );
            } elseif ($product->categorie === 'produit_capillaire') {
                $product->produitCapillaire()->updateOrCreate(
                    ['product_id' => $product->id],
                    $request->only(['nom', 'effet_id', 'nature_action_id', 'volume'])
                );
            }

            app(StockService::class)->setStock(
                $product,
                (int) $validated['quantite'],
                'Correction depuis le gestionnaire produit'
            );
        });

        return redirect()->route('admin.products.index')->with('success', 'Produit mis à jour avec succès.');
    }

    /**
     * Supprimer un produit
     */
    public function destroy(Product $product)
    {
        if ($product->categorie === 'meche_extension' && $product->mecheExtension) {
            $product->mecheExtension->delete();
        }

        if ($product->categorie === 'produit_capillaire' && $product->produitCapillaire) {
            $product->produitCapillaire->delete();
        }

        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Produit supprimé avec succès.');
    }
}
