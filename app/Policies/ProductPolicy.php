<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\Store;
use App\Models\StoreUser;
use App\Models\User;

class ProductPolicy
{
    public function viewAny(User $user, Store $store): bool
    {
        return $this->isActiveManager($user, $store);
    }

    public function create(User $user, Store $store): bool
    {
        return $this->isActiveManager($user, $store);
    }

    public function view(User $user, Product $product): bool
    {
        return $this->canManageProductStore($user, $product);
    }

    public function update(User $user, Product $product): bool
    {
        return $this->canManageProductStore($user, $product);
    }

    public function delete(User $user, Product $product): bool
    {
        // Physical deletion is not part of the catalogue V1 workflow.
        return false;
    }

    private function canManageProductStore(User $user, Product $product): bool
    {
        $store = $product->store;

        return $store !== null && $this->isActiveManager($user, $store);
    }

    private function isActiveManager(User $user, Store $store): bool
    {
        return $store->is_active && $store->storeUsers()
            ->where('user_id', $user->getKey())
            ->where('role', StoreUser::ROLE_MANAGER)
            ->where('is_active', true)
            ->exists();
    }
}
