<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Products\ChangeProductStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductStatusController extends Controller
{
    public function update(Request $request, int $product, ChangeProductStatus $changeProductStatus): RedirectResponse
    {
        $store = $request->attributes->get('activeStore');

        $validated = $request->validate([
            'status' => ['required', Rule::in([Product::STATUS_ACTIVE, Product::STATUS_ARCHIVED])],
        ]);

        $productModel = Product::query()
            ->whereKey($product)
            ->where('store_id', $store->id)
            ->firstOrFail();

        $updated = $changeProductStatus->handle(
            $request->user(),
            $productModel,
            $validated['status']
        );

        $message = $updated->status === Product::STATUS_ACTIVE
            ? 'Le produit a été activé.'
            : 'Le produit a été archivé.';

        return redirect()
            ->route('products.show', $updated)
            ->with('status', $message);
    }
}
