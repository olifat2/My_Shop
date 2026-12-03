<?php

namespace App\Providers;

use App\Models\Commande;
use App\Models\User;
use App\Policies\CommandePolicy;
use App\Policies\ProfilePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Commande::class, CommandePolicy::class);
        Gate::policy(User::class, ProfilePolicy::class);
    }
}
