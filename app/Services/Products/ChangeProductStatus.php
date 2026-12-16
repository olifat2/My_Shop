<?php

namespace App\Services\Products;

use App\Models\CategoryAttributeTemplate;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\StoreUser;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ChangeProductStatus
{
    public function handle(User $manager, Product $product, string $status): Product
    {
        Gate::forUser($manager)->authorize('update', $product);

        if (! in_array($status, Product::STATUSES, true)) {
            throw ValidationException::withMessages([
                'status' => 'Le statut demandé est invalide.',
            ]);
        }

        return DB::transaction(function () use ($manager, $product, $status): Product {
            $locked = Product::query()
                ->whereKey($product->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedStore = Store::query()
                ->whereKey($locked->store_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedStore->is_active) {
                throw new AuthorizationException('La boutique est inactive.');
            }

            $hasActiveMembership = StoreUser::query()
                ->where('store_id', $locked->store_id)
                ->where('user_id', $manager->getKey())
                ->where('role', StoreUser::ROLE_MANAGER)
                ->where('is_active', true)
                ->exists();

            if (! $hasActiveMembership) {
                throw new AuthorizationException('Vous ne disposez plus des droits de gestion de cette boutique.');
            }

            $allowedTransitions = match ($locked->status) {
                Product::STATUS_DRAFT => [Product::STATUS_ACTIVE, Product::STATUS_ARCHIVED],
                Product::STATUS_ACTIVE => [Product::STATUS_ARCHIVED],
                Product::STATUS_ARCHIVED => [],
                default => [],
            };

            if ($status !== $locked->status && ! in_array($status, $allowedTransitions, true)) {
                throw ValidationException::withMessages([
                    'status' => 'Cette transition de statut n’est pas autorisée dans le parcours V1.',
                ]);
            }

            if ($status === Product::STATUS_ACTIVE && $locked->status !== Product::STATUS_ACTIVE) {
                $this->assertReadyForActivation($locked);
            }

            $locked->status = $status;
            $locked->save();

            return $locked->fresh([
                'store',
                'category',
                'variants.attributeValues.attributeTemplate',
                'variants.components',
                'attributeValues.attributeTemplate',
            ]);
        }, 3);
    }

    private function assertReadyForActivation(Product $product): void
    {
        $category = $product->category()->first();

        if ($category === null || ! $category->is_active || ! $category->is_assignable) {
            throw ValidationException::withMessages([
                'store_category_id' => 'La catégorie du produit est inactive ou ne peut pas recevoir de produits.',
            ]);
        }

        $variants = ProductVariant::query()
            ->where('product_id', $product->id)
            ->where('is_active', true)
            ->with('attributeValues')
            ->get();

        if ($variants->isEmpty()) {
            throw ValidationException::withMessages([
                'variants' => 'Un produit actif doit posséder au moins une variante active.',
            ]);
        }

        if (! $variants->contains(fn (ProductVariant $variant): bool => $variant->is_default)) {
            throw ValidationException::withMessages([
                'variants' => 'Un produit actif doit posséder une variante principale active.',
            ]);
        }

        $templateId = $category->category_template_id;

        if ($templateId === null) {
            throw ValidationException::withMessages([
                'store_category_id' => 'La catégorie ne possède pas de modèle de caractéristiques en V1.',
            ]);
        }

        $assignments = CategoryAttributeTemplate::query()
            ->where('business_domain_version_id', $product->business_domain_version_id)
            ->where('category_template_id', $templateId)
            ->where('is_required', true)
            ->with('attributeTemplate')
            ->get();

        $productAttributeIds = $product->attributeValues()
            ->pluck('attribute_template_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        foreach ($assignments as $assignment) {
            $attribute = $assignment->attributeTemplate;

            if ($attribute === null || ! $attribute->is_active) {
                continue;
            }

            if ($assignment->value_scope === 'product'
                && ! in_array((int) $attribute->id, $productAttributeIds, true)) {
                throw ValidationException::withMessages([
                    'attributes.'.$attribute->code => 'Cette caractéristique est obligatoire pour activer le produit.',
                ]);
            }

            if ($assignment->value_scope === 'variant') {
                foreach ($variants as $variant) {
                    $hasValue = $variant->attributeValues->contains(
                        fn ($value): bool => (int) $value->attribute_template_id === (int) $attribute->id
                    );

                    if (! $hasValue) {
                        throw ValidationException::withMessages([
                            'variants.'.$variant->id.'.attributes.'.$attribute->code => 'Cette caractéristique est obligatoire pour chaque variante active.',
                        ]);
                    }
                }
            }
        }
    }
}
