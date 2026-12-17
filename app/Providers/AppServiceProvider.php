<?php

namespace App\Providers;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Store;
use App\Models\StoreCategory;
use App\Policies\ProductImagePolicy;
use App\Policies\ProductPolicy;
use App\Policies\StoreCategoryPolicy;
use App\Policies\StorePolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Store::class, StorePolicy::class);
        Gate::policy(StoreCategory::class, StoreCategoryPolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(ProductImage::class, ProductImagePolicy::class);

        RateLimiter::for('login', function (Request $request): Limit {
            $email = Str::lower((string) $request->input('email'));

            return Limit::perMinute(5)
                ->by(Str::transliterate($email.'|'.$request->ip()));
        });
    }
}
