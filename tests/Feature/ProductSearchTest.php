<?php

namespace Tests\Feature;

use App\Models\Effets;
use App\Models\Nature_Actions;
use App\Models\Product;
use App\Models\Produit_Capillaire;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_finds_active_product_by_sku(): void
    {
        $effet = Effets::create(['nom' => 'Hydratant']);
        $nature = Nature_Actions::create(['nom' => 'Soin']);

        $activeProduct = Product::create([
            'sku' => 'TEST-SKU-100',
            'categorie' => 'produit_capillaire',
            'poids' => 100,
            'prix_achat' => 500,
            'prix_unitaire' => 800,
            'stock_minimum' => 2,
            'actif' => true,
        ]);

        Produit_Capillaire::create([
            'product_id' => $activeProduct->id,
            'nom' => 'Huile test',
            'volume' => 250,
            'effet_id' => $effet->id,
            'nature_action_id' => $nature->id,
        ]);

        $inactiveProduct = Product::create([
            'sku' => 'OTHER-SKU-200',
            'categorie' => 'produit_capillaire',
            'poids' => 100,
            'prix_achat' => 500,
            'prix_unitaire' => 800,
            'stock_minimum' => 2,
            'actif' => false,
        ]);

        Produit_Capillaire::create([
            'product_id' => $inactiveProduct->id,
            'nom' => 'Produit absent',
            'volume' => 250,
            'effet_id' => $effet->id,
            'nature_action_id' => $nature->id,
        ]);

        $this->get('/produits/recherche?q=TEST-SKU')
            ->assertOk()
            ->assertSee('TEST-SKU-100');
    }

    public function test_search_does_not_return_inactive_product(): void
    {
        $effet = Effets::create(['nom' => 'Hydratant 2']);
        $nature = Nature_Actions::create(['nom' => 'Soin 2']);

        $product = Product::create([
            'sku' => 'INACTIVE-SKU',
            'categorie' => 'produit_capillaire',
            'poids' => 100,
            'prix_achat' => 500,
            'prix_unitaire' => 800,
            'stock_minimum' => 2,
            'actif' => false,
        ]);

        Produit_Capillaire::create([
            'product_id' => $product->id,
            'nom' => 'Produit inactif',
            'volume' => 250,
            'effet_id' => $effet->id,
            'nature_action_id' => $nature->id,
        ]);

        $this->get('/produits/recherche?q=INACTIVE')
            ->assertOk()
            ->assertDontSee('INACTIVE-SKU');
    }
}
