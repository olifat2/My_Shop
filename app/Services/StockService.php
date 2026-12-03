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
        $allowedTypes = ['initial', 'adjustment', 'sale', 'cancel_sale', 'return', 'loss'];

        if (! in_array($type, $allowedTypes, true)) {
            throw new RuntimeException("Type de mouvement de stock invalide : {$type}.");
        }

        if ($quantity === 0) {
            throw new RuntimeException('La quantité du mouvement ne peut pas être zéro.');
        }

        if (in_array($type, ['sale', 'loss'], true) && $quantity > 0) {
            throw new RuntimeException("Un mouvement {$type} doit diminuer le stock.");
        }

        if (in_array($type, ['return', 'cancel_sale'], true) && $quantity < 0) {
            throw new RuntimeException("Un mouvement {$type} doit augmenter le stock.");
        }

        return DB::transaction(function () use ($product, $quantity, $type, $attributes) {
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->id);
            $reference = $attributes['reference'] ?? null;

            if (in_array($type, ['sale', 'cancel_sale'], true) && $reference) {
                $existing = $lockedProduct->stockMovements()
                    ->where('type', $type)
                    ->where('reference', $reference)
                    ->first();

                if ($existing) {
                    return $existing;
                }
            }

            if ($quantity < 0) {
                $available = (int) $lockedProduct->stockMovements()->sum('quantity');
                if ($available + $quantity < 0) {
                    throw new RuntimeException('Stock insuffisant.');
                }
            }

            return $lockedProduct->stockMovements()->create([
                'user_id' => $attributes['user_id'] ?? auth()->id(),
                'type' => $type,
                'quantity' => $quantity,
                'reason' => $attributes['reason'] ?? null,
                'reference' => $reference,
            ]);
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
