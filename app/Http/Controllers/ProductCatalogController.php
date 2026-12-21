<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StoreCategory;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductCatalogController extends Controller
{
    public function index(Request $request): View
    {
        $store = $request->attributes->get('activeStore');

        Gate::forUser($request->user())->authorize('viewAny', [Product::class, $store]);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => [
                'nullable',
                'integer',
                Rule::exists('store_categories', 'id')->where(fn ($query) => $query
                    ->where('store_id', $store->id)
                    ->where('business_domain_version_id', $store->business_domain_version_id)
                    ->where('is_active', true)
                    ->where('is_assignable', true)),
            ],
            'status' => ['nullable', Rule::in(Product::STATUSES)],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));

        $productsQuery = Product::query()
            ->forStore((int) $store->id)
            ->with([
                'category:id,name',
                'defaultVariant:id,product_id,sku,label,price,is_active',
            ])
            ->withCount('variants')
            ->withCount([
                'variants as active_variants_count' => static fn (EloquentBuilder $query) => $query->where('is_active', true),
            ])
            ->withMin('variants', 'price')
            ->withMax('variants', 'price');

        if ($search !== '') {
            $needle = '%'.mb_strtolower($search).'%';

            $productsQuery->where(function (EloquentBuilder $query) use ($needle): void {
                $query->whereRaw('LOWER(products.name) LIKE ?', [$needle])
                    ->orWhereRaw("LOWER(COALESCE(products.brand, '')) LIKE ?", [$needle])
                    ->orWhereHas('variants', static function (EloquentBuilder $variantQuery) use ($needle): void {
                        $variantQuery->whereRaw("LOWER(COALESCE(product_variants.sku, '')) LIKE ?", [$needle])
                            ->orWhereRaw("LOWER(COALESCE(product_variants.label, '')) LIKE ?", [$needle]);
                    });
            });
        }

        if (! empty($filters['category'])) {
            $productsQuery->where('store_category_id', (int) $filters['category']);
        }

        if (! empty($filters['status'])) {
            $productsQuery->where('status', $filters['status']);
        }

        $products = $productsQuery
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $categories = StoreCategory::query()
            ->where('store_id', $store->id)
            ->where('business_domain_version_id', $store->business_domain_version_id)
            ->where('is_active', true)
            ->where('is_assignable', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name']);

        $groupedCounts = Product::query()
            ->forStore((int) $store->id)
            ->select('status')
            ->selectRaw('COUNT(*) AS aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $statusCounts = collect(Product::STATUSES)->mapWithKeys(
            static fn (string $status): array => [$status => (int) ($groupedCounts[$status] ?? 0)]
        );

        return view('products.index', [
            'store' => $store,
            'products' => $products,
            'categories' => $categories,
            'filters' => [
                'search' => $search,
                'category' => $filters['category'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
            'statusCounts' => $statusCounts,
            'totalProducts' => (int) $statusCounts->sum(),
        ]);
    }
}
