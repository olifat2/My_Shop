<?php

namespace App\Http\Controllers;

use App\Models\StoreCategory;
use App\Services\Products\CreateProduct;
use App\Services\Products\GetProductAttributeSchema;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductCreationController extends Controller
{
    public function create(Request $request): View
    {
        return view('products.create', [
            'store' => $request->attributes->get('activeStore'),
        ]);
    }

    public function store(Request $request, CreateProduct $createProduct): RedirectResponse
    {
        $store = $request->attributes->get('activeStore');

        $product = $createProduct->handle(
            $request->user(),
            $store,
            $request->except(['_token', '_method'])
        );

        return redirect()
            ->route('products.create')
            ->with('status', sprintf(
                'Le produit « %s » a été enregistré en brouillon (référence #%d).',
                $product->name,
                $product->id
            ));
    }

    public function categories(Request $request): JsonResponse
    {
        $store = $request->attributes->get('activeStore');

        $categories = StoreCategory::query()
            ->where('store_id', $store->id)
            ->where('business_domain_version_id', $store->business_domain_version_id)
            ->where('is_active', true)
            ->where('is_assignable', true)
            ->whereNotNull('category_template_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'description']);

        return response()->json([
            'data' => $categories->map(static fn (StoreCategory $category): array => [
                'id' => (int) $category->id,
                'code' => $category->code,
                'name' => $category->name,
                'description' => $category->description,
            ])->values(),
        ]);
    }

    public function schema(
        Request $request,
        int $category,
        GetProductAttributeSchema $getProductAttributeSchema
    ): JsonResponse {
        $store = $request->attributes->get('activeStore');

        return response()->json([
            'data' => $getProductAttributeSchema->handle(
                $request->user(),
                $store,
                $category
            ),
        ]);
    }
}
