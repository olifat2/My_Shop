<?php

namespace App\Services\Stores;

use App\Models\Store;
use App\Models\StoreUser;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class AccessibleStores
{
    /**
     * Return only active stores for which the user has an active manager
     * membership. This query is the single source of truth for web access.
     *
     * @return Builder<Store>
     */
    public function queryFor(User $user): Builder
    {
        return Store::query()
            ->where('is_active', true)
            ->whereHas('storeUsers', function (Builder $query) use ($user): void {
                $query
                    ->where('user_id', $user->getKey())
                    ->where('role', StoreUser::ROLE_MANAGER)
                    ->where('is_active', true);
            })
            ->orderBy('name')
            ->orderBy('id');
    }
}
