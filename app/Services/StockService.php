<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StockService
{
    public function quantity(Product $product): int
    {
        return (int) $product->stockMovements()->sum('quantity');
    }

    public function ensureAvailable(Product $product, int $quantity): void
    {
        if ($quantity < 1) {
            throw new RuntimeException('La quantité doit être supérieure à zéro.');
        }

        if ($this->quantity($product) < $quantity) {
            throw new RuntimeException("Stock insuffisant pour {$product->sku}.");
        }
    }

    public function move(Product $product, int $quantity, string $type, array $attributes = []): StockMovement
    {
        return DB::transaction(function () use ($product, $quantity, $type, $attributes) {
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->id);

            $movement = $lockedProduct->stockMovements()->create([
                'user_id' => $attributes['user_id'] ?? auth()->id(),
                'type' => $type,
                'quantity' => $quantity,
                'reason' => $attributes['reason'] ?? null,
                'reference' => $attributes['reference'] ?? null,
            ]);

            if ($quantity < 0) {
                $available = (int) $lockedProduct->stockMovements()->sum('quantity');
                if ($available < 0) {
                    $movement->delete();
                    throw new RuntimeException('Stock insuffisant.');
                }
            }

            return $movement;
        });
    }

    public function setStock(Product $product, int $quantity, string $reason = 'Ajustement d’inventaire'): ?StockMovement
    {
        $difference = $quantity - $this->quantity($product);

        if ($difference === 0) {
            return null;
        }

        return $this->move(
            $product,
            $difference,
            'adjustment',
            ['reason' => $reason]
        );
    }
}
