<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Store;
use App\Models\StoreUser;
use App\Models\User;

class ProductImagePolicy
{
    public function view(User $user, ProductImage $image): bool
    {
        return $this->isActiveStoreManager($user, $image->product?->store);
    }

    public function create(User $user, Product $product): bool
    {
        return $product->status !== Product::STATUS_ARCHIVED
            && $this->isActiveStoreManager($user, $product->store);
    }

    public function update(User $user, ProductImage $image): bool
    {
        return $image->product?->status !== Product::STATUS_ARCHIVED
            && $this->isActiveStoreManager($user, $image->product?->store);
    }

    public function delete(User $user, ProductImage $image): bool
    {
        return $image->product?->status !== Product::STATUS_ARCHIVED
            && $this->isActiveStoreManager($user, $image->product?->store);
    }

    public function reorder(User $user, Product $product): bool
    {
        return $product->status !== Product::STATUS_ARCHIVED
            && $this->isActiveStoreManager($user, $product->store);
    }

    private function isActiveStoreManager(User $user, ?Store $store): bool
    {
        return $store !== null
            && $store->is_active
            && $store->storeUsers()
                ->where('user_id', $user->getKey())
                ->where('role', StoreUser::ROLE_MANAGER)
                ->where('is_active', true)
                ->exists();
    }
}
