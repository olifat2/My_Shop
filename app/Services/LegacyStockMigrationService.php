<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class LegacyStockMigrationService
{
    public function migrate(): int
    {
        $created = 0;

        $legacyStocks = DB::table('stocks')
            ->select('product_id')
            ->selectRaw('SUM(quantite) as quantity')
            ->selectRaw('MIN(created_at) as created_at')
            ->groupBy('product_id')
            ->get();

        foreach ($legacyStocks as $stock) {
            $quantity = (int) $stock->quantity;

            if ($quantity === 0) {
                continue;
            }

            $exists = DB::table('stock_movements')
                ->where('product_id', $stock->product_id)
                ->where('type', 'initial')
                ->where('reference', 'legacy-stock-migration')
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('stock_movements')->insert([
                'product_id' => $stock->product_id,
                'user_id' => null,
                'type' => 'initial',
                'quantity' => $quantity,
                'reason' => 'Migration du stock existant',
                'reference' => 'legacy-stock-migration',
                'created_at' => $stock->created_at ?? now(),
                'updated_at' => now(),
            ]);

            $created++;
        }

        return $created;
    }
}
