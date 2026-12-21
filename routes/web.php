<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductCatalogController;
use App\Http\Controllers\ProductCreationController;
use App\Http\Controllers\ProductDetailController;
use App\Http\Controllers\ProductImageDeliveryController;
use App\Http\Controllers\ProductStatusController;
use App\Http\Controllers\StoreSelectionController;
use App\Http\Middleware\EnsureActiveManagerStore;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(Auth::check() ? 'store.resolve' : 'login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/stores/resolve', [StoreSelectionController::class, 'resolve'])->name('store.resolve');
    Route::get('/stores/select', [StoreSelectionController::class, 'show'])->name('stores.select');
    Route::post('/stores/select', [StoreSelectionController::class, 'store'])->name('stores.select.store');
    Route::get('/stores/unavailable', [StoreSelectionController::class, 'unavailable'])->name('stores.unavailable');

    Route::middleware(EnsureActiveManagerStore::class)->group(function (): void {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        Route::get('/products', [ProductCatalogController::class, 'index'])->name('products.index');
        Route::get('/products/create', [ProductCreationController::class, 'create'])
            ->name('products.create');
        Route::post('/products', [ProductCreationController::class, 'store'])
            ->name('products.store');
        Route::get('/products/{product}', [ProductDetailController::class, 'show'])
            ->whereNumber('product')
            ->name('products.show');
        Route::get('/products/{product}/images/{image}', [ProductImageDeliveryController::class, 'show'])
            ->whereNumber('product')
            ->whereNumber('image')
            ->name('products.images.show');

        Route::patch('/products/{product}/status', [ProductStatusController::class, 'update'])
            ->whereNumber('product')
            ->name('products.status.update');

        Route::prefix('products/create')->name('products.create.')->group(function (): void {
            Route::get('/categories', [ProductCreationController::class, 'categories'])
                ->name('categories');
            Route::get('/categories/{category}/schema', [ProductCreationController::class, 'schema'])
                ->whereNumber('category')
                ->name('schema');
        });
    });
});
