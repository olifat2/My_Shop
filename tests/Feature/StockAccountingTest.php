<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockAccountingTest extends TestCase
{
    use RefreshDatabase;

    public function test_initial_and_adjustment_movements_calculate_stock(): void
    {
        $product = Product::create([
            'categorie' => 'produit_capillaire',
            'poids' => 100,
            'prix_achat' => 500,
            'prix_unitaire' => 800,
            'stock_minimum' => 2,
            'actif' => true,
        ]);

        $service = app(StockService::class);
        $service->move($product, 10, 'initial', ['reason' => 'Stock initial']);
        $service->move($product, -3, 'sale', ['reason' => 'Vente test']);

        $this->assertSame(7, $product->stockQuantity());
        $this->assertSame(2, $product->stockMovements()->count());
    }

    public function test_invalid_movement_type_is_rejected(): void
    {
        $product = Product::create([
            'categorie' => 'produit_capillaire',
            'poids' => 100,
            'prix_achat' => 500,
            'prix_unitaire' => 800,
            'stock_minimum' => 2,
            'actif' => true,
        ]);

        $this->expectException(\RuntimeException::class);
        app(StockService::class)->move($product, 1, 'unknown_type');
    }

    public function test_zero_movement_is_rejected(): void
    {
        $product = Product::create([
            'categorie' => 'produit_capillaire',
            'poids' => 100,
            'prix_achat' => 500,
            'prix_unitaire' => 800,
            'stock_minimum' => 2,
            'actif' => true,
        ]);

        $this->expectException(\RuntimeException::class);
        app(StockService::class)->move($product, 0, 'adjustment');
    }

    public function test_same_sale_reference_is_idempotent(): void
    {
        $product = Product::create([
            'categorie' => 'produit_capillaire',
            'poids' => 100,
            'prix_achat' => 500,
            'prix_unitaire' => 800,
            'stock_minimum' => 2,
            'actif' => true,
        ]);

        $service = app(StockService::class);
        $service->move($product, 5, 'initial');

        $first = $service->move($product, -2, 'sale', ['reference' => 'CMD-TEST']);
        $second = $service->move($product, -2, 'sale', ['reference' => 'CMD-TEST']);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(3, $product->stockQuantity());
    }

    public function test_outgoing_movement_cannot_make_stock_negative(): void
    {
        $product = Product::create([
            'categorie' => 'produit_capillaire',
            'poids' => 100,
            'prix_achat' => 500,
            'prix_unitaire' => 800,
            'stock_minimum' => 2,
            'actif' => true,
        ]);

        app(StockService::class)->move($product, 2, 'initial');

        $this->expectException(\RuntimeException::class);
        app(StockService::class)->ensureAvailable($product, 3);
    }
}
