<?php

namespace App\Services\ProductImages;

use App\Models\Product;
use App\Models\StoreUser;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class ProductImageManagerGuard
{
    /**
     * Re-check authorization under the transaction's product lock. This avoids
     * relying only on a previously loaded Store/User membership snapshot.
     */
    public function lockManageableProduct(User $manager, int $productId): Product
    {
        $product = Product::query()
            ->whereKey($productId)
            ->lockForUpdate()
            ->firstOrFail();

        $store = $product->store()->first();

        if ($store === null || ! $store->is_active) {
            throw new AuthorizationException('La boutique est inactive ou inaccessible.');
        }

        $isManager = $store->storeUsers()
            ->where('user_id', $manager->getKey())
            ->where('role', StoreUser::ROLE_MANAGER)
            ->where('is_active', true)
            ->exists();

        if (! $isManager) {
            throw new AuthorizationException('Vous ne disposez pas des droits de gestion de cette boutique.');
        }

        if ($product->status === Product::STATUS_ARCHIVED) {
            throw ValidationException::withMessages([
                'product' => 'Les images d’un produit archivé ne peuvent plus être modifiées.',
            ]);
        }

        return $product;
    }
}
