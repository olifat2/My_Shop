<?php

namespace App\Http\Middleware;

use App\Models\Store;
use App\Models\StoreUser;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveManagerStore
{
    public function handle(Request $request, Closure $next): Response
    {
        $storeId = $request->session()->get('active_store_id');

        if (! is_numeric($storeId) || (int) $storeId < 1) {
            return redirect()->route('store.resolve');
        }

        $store = Store::query()
            ->whereKey((int) $storeId)
            ->where('is_active', true)
            ->whereHas('storeUsers', function ($query) use ($request): void {
                $query->where('user_id', $request->user()->getKey())
                    ->where('role', StoreUser::ROLE_MANAGER)
                    ->where('is_active', true);
            })
            ->first();

        if ($store === null) {
            $request->session()->forget('active_store_id');

            return redirect()->route('store.resolve');
        }

        $request->attributes->set('activeStore', $store);

        return $next($request);
    }
}
