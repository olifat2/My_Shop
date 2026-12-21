<?php

namespace App\Services\Products;

use App\Models\CategoryAttributeTemplate;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreCategory;
use App\Models\StoreUser;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class GetProductAttributeSchema
{
    /**
     * Return the active attribute definitions applicable to a store category.
     *
     * The result is split by value scope so a product form can render fields
     * separately from the fields repeated for each variant.
     *
     * @return array{
     *     category: array{
     *         store_category_id: int,
     *         category_template_id: int,
     *         code: string,
     *         name: string
     *     },
     *     attributes: array{
     *         product: array<int, array<string, mixed>>,
     *         variant: array<int, array<string, mixed>>
     *     }
     * }
     */
    public function handle(User $manager, Store $store, StoreCategory|int $category): array
    {
        Gate::forUser($manager)->authorize('create', [Product::class, $store]);

        $categoryId = $category instanceof StoreCategory
            ? (int) $category->getKey()
            : $category;

        return DB::transaction(function () use ($manager, $store, $categoryId): array {
            $lockedStore = Store::query()
                ->whereKey($store->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedStore->is_active) {
                throw new AuthorizationException('La boutique est inactive.');
            }

            $hasActiveMembership = StoreUser::query()
                ->where('store_id', $lockedStore->id)
                ->where('user_id', $manager->getKey())
                ->where('role', StoreUser::ROLE_MANAGER)
                ->where('is_active', true)
                ->exists();

            if (! $hasActiveMembership) {
                throw new AuthorizationException('Vous ne disposez plus des droits de gestion de cette boutique.');
            }

            $lockedCategory = StoreCategory::query()
                ->whereKey($categoryId)
                ->where('store_id', $lockedStore->id)
                ->where('business_domain_version_id', $lockedStore->business_domain_version_id)
                ->lockForUpdate()
                ->first();

            if ($lockedCategory === null
                || ! $lockedCategory->is_active
                || ! $lockedCategory->is_assignable
                || $lockedCategory->category_template_id === null) {
                throw ValidationException::withMessages([
                    'store_category_id' => 'La catégorie doit être active, sélectionnable et appartenir à la boutique.',
                ]);
            }

            $assignments = CategoryAttributeTemplate::query()
                ->where('business_domain_version_id', $lockedStore->business_domain_version_id)
                ->where('category_template_id', $lockedCategory->category_template_id)
                ->whereHas('attributeTemplate', static function ($query): void {
                    $query->where('is_active', true);
                })
                ->with(['attributeTemplate' => static function ($query): void {
                    $query->select([
                        'id',
                        'business_domain_version_id',
                        'code',
                        'name',
                        'description',
                        'data_type',
                        'unit_code',
                        'options',
                        'is_active',
                    ]);
                }])
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $attributes = [
                'product' => [],
                'variant' => [],
            ];

            foreach ($assignments as $assignment) {
                $attribute = $assignment->attributeTemplate;

                // The whereHas clause filters inactive records; this guard also
                // protects the mapping if the relationship is unexpectedly absent.
                if ($attribute === null || ! $attribute->is_active) {
                    continue;
                }

                if (! array_key_exists($assignment->value_scope, $attributes)) {
                    throw ValidationException::withMessages([
                        'attributes' => 'Une association possède un niveau d’application non pris en charge.',
                    ]);
                }

                $attributes[$assignment->value_scope][] = [
                    'id' => (int) $attribute->id,
                    'code' => $attribute->code,
                    'name' => $attribute->name,
                    'description' => $attribute->description,
                    'data_type' => $attribute->data_type,
                    'unit_code' => $attribute->unit_code,
                    'options' => $attribute->options,
                    'is_required' => (bool) $assignment->is_required,
                    'value_scope' => $assignment->value_scope,
                    'sort_order' => (int) $assignment->sort_order,
                ];
            }

            return [
                'category' => [
                    'store_category_id' => (int) $lockedCategory->id,
                    'category_template_id' => (int) $lockedCategory->category_template_id,
                    'code' => $lockedCategory->code,
                    'name' => $lockedCategory->name,
                ],
                'attributes' => $attributes,
            ];
        }, 3);
    }
}
