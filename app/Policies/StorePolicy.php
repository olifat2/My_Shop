<?php

namespace App\Policies;

use App\Models\Store;
use App\Models\StoreUser;
use App\Models\User;

class StorePolicy
{
    public function view(User $user, Store $store): bool
    {
        return $this->isActiveManager($user, $store);
    }

    public function update(User $user, Store $store): bool
    {
        return $this->isActiveManager($user, $store);
    }

    public function delete(User $user, Store $store): bool
    {
        return false;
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
