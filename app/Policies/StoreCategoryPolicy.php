<?php

namespace App\Policies;

use App\Models\Store;
use App\Models\StoreCategory;
use App\Models\StoreUser;
use App\Models\User;

class StoreCategoryPolicy
{
    public function viewAny(User $user, Store $store): bool
    {
        return $store->is_active && $store->storeUsers()
            ->where('user_id', $user->getKey())
            ->where('role', StoreUser::ROLE_MANAGER)
            ->where('is_active', true)
            ->exists();
    }

    public function view(User $user, StoreCategory $category): bool
    {
        return $category->store()
            ->where('is_active', true)
            ->whereHas('storeUsers', function ($query) use ($user): void {
                $query->where('user_id', $user->getKey())
                    ->where('role', StoreUser::ROLE_MANAGER)
                    ->where('is_active', true);
            })
            ->exists();
    }

    public function create(User $user, Store $store): bool
    {
        return false;
    }

    public function update(User $user, StoreCategory $category): bool
    {
        return false;
    }

    public function delete(User $user, StoreCategory $category): bool
    {
        return false;
    }
}
