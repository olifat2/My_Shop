<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\LegacyStockMigrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LegacyStockMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_stock_rows_are_grouped_and_migrated_once(): void
    {
        $product = Product::create([
            'categorie' => 'produit_capillaire',
            'poids' => 100,
            'prix_achat' => 500,
            'prix_unitaire' => 800,
            'stock_minimum' => 2,
            'actif' => true,
        ]);

        DB::table('stocks')->insert([
            [
                'product_id' => $product->id,
                'quantite' => 10,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'product_id' => $product->id,
                'quantite' => -3,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'product_id' => $product->id,
                'quantite' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $service = app(LegacyStockMigrationService::class);

        $this->assertSame(1, $service->migrate());
        $this->assertSame(0, $service->migrate());

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'initial',
            'quantity' => 9,
            'reference' => 'legacy-stock-migration',
        ]);

        $this->assertSame(9, $product->fresh()->stockQuantity());
    }

    public function test_zero_total_is_not_migrated(): void
    {
        $product = Product::create([
            'categorie' => 'produit_capillaire',
            'poids' => 100,
            'prix_achat' => 500,
            'prix_unitaire' => 800,
            'stock_minimum' => 2,
            'actif' => true,
        ]);

        DB::table('stocks')->insert([
            [
                'product_id' => $product->id,
                'quantite' => 5,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'product_id' => $product->id,
                'quantite' => -5,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->assertSame(0, app(LegacyStockMigrationService::class)->migrate());
        $this->assertDatabaseMissing('stock_movements', [
            'product_id' => $product->id,
        ]);
    }
}
