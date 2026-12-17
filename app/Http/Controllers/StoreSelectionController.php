<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Models\StoreUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StoreSelectionController extends Controller
{
    public function resolve(Request $request): RedirectResponse|View
    {
        $stores = $this->accessibleStores($request);

        if ($stores->isEmpty()) {
            $request->session()->forget('active_store_id');

            return redirect()->route('stores.unavailable');
        }

        $activeStoreId = $request->session()->get('active_store_id');

        if ($activeStoreId !== null && $stores->contains('id', (int) $activeStoreId)) {
            return redirect()->route('dashboard');
        }

        $request->session()->forget('active_store_id');

        if ($stores->count() === 1) {
            $request->session()->put('active_store_id', $stores->first()->id);

            return redirect()->route('dashboard');
        }

        return view('stores.select', ['stores' => $stores]);
    }

    public function show(Request $request): RedirectResponse|View
    {
        return $this->resolve($request);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'store_id' => ['required', 'integer', 'min:1'],
        ]);

        $store = Store::query()->findOrFail($validated['store_id']);

        Gate::authorize('view', $store);

        $request->session()->put('active_store_id', $store->id);

        return redirect()->route('dashboard');
    }

    public function unavailable(): View
    {
        return view('stores.unavailable');
    }

    private function accessibleStores(Request $request)
    {
        return Store::query()
            ->where('is_active', true)
            ->whereHas('storeUsers', function ($query) use ($request): void {
                $query->where('user_id', $request->user()->getKey())
                    ->where('role', StoreUser::ROLE_MANAGER)
                    ->where('is_active', true);
            })
            ->orderBy('name')
            ->get();
    }
}
