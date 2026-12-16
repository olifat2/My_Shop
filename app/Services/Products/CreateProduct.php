<?php

namespace App\Services\Products;

use App\Models\AttributeTemplate;
use App\Models\CategoryAttributeTemplate;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\ProductVariant;
use App\Models\ProductVariantComponent;
use App\Models\Store;
use App\Models\StoreCategory;
use App\Models\User;
use App\Models\VariantAttributeValue;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CreateProduct
{
    /**
     * Create a product, its variants, attribute values and pack components atomically.
     *
     * Attributes are keyed by the stable attribute-template code, for example:
     * ['fiber_nature' => 'unconfirmed'].
     *
     * @param  array<string, mixed>  $payload
     */
    public function handle(User $manager, Store $store, array $payload): Product
    {
        Gate::forUser($manager)->authorize('create', [Product::class, $store]);

        $validated = Validator::make($payload, [
            'store_category_id' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:200'],
            'brand' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'status' => ['sometimes', 'in:draft,active'],
            'attributes' => ['sometimes', 'array'],
            'variants' => ['required', 'array', 'min:1'],
            'variants.*.sku' => ['nullable', 'string', 'max:100'],
            'variants.*.label' => ['nullable', 'string', 'max:150'],
            'variants.*.price' => ['required', 'numeric', 'gt:0'],
            'variants.*.is_default' => ['sometimes', 'boolean'],
            'variants.*.is_active' => ['sometimes', 'boolean'],
            'variants.*.attributes' => ['sometimes', 'array'],
            'variants.*.components' => ['sometimes', 'array'],
            'variants.*.components.*.component_label' => ['required', 'string', 'max:150'],
            'variants.*.components.*.quantity' => ['sometimes', 'integer', 'min:1'],
            'variants.*.components.*.measure_value' => ['nullable', 'numeric', 'gt:0'],
            'variants.*.components.*.measure_unit_code' => ['nullable', 'string', 'max:20'],
            'variants.*.components.*.sort_order' => ['sometimes', 'integer', 'min:0'],
            'variants.*.components.*.notes' => ['nullable', 'string'],
        ])->validate();

        return DB::transaction(function () use ($manager, $store, $validated): Product {
            $lockedStore = Store::query()
                ->whereKey($store->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedStore->is_active) {
                throw ValidationException::withMessages([
                    'store' => 'Une boutique inactive ne peut pas recevoir de nouveaux produits.',
                ]);
            }

            // Re-check membership inside the transaction so a stale Store instance
            // cannot be used after the manager has been deactivated.
            if (! $lockedStore->storeUsers()
                ->where('user_id', $manager->getKey())
                ->where('role', 'manager')
                ->where('is_active', true)
                ->exists()) {
                throw new AuthorizationException('Vous ne disposez plus des droits de gestion de cette boutique.');
            }

            $category = StoreCategory::query()
                ->whereKey($validated['store_category_id'])
                ->where('store_id', $lockedStore->id)
                ->where('business_domain_version_id', $lockedStore->business_domain_version_id)
                ->lockForUpdate()
                ->first();

            if ($category === null || ! $category->is_active || ! $category->is_assignable || $category->category_template_id === null) {
                throw ValidationException::withMessages([
                    'store_category_id' => 'La catégorie doit être active, sélectionnable et issue du référentiel MyShop de la boutique.',
                ]);
            }

            $variantsInput = $validated['variants'];
            $defaultIndexes = [];
            foreach ($variantsInput as $index => $variantInput) {
                if (($variantInput['is_default'] ?? false) === true || ($variantInput['is_default'] ?? null) === 1 || ($variantInput['is_default'] ?? null) === '1') {
                    $defaultIndexes[] = $index;
                }
            }

            if (count($defaultIndexes) > 1) {
                throw ValidationException::withMessages([
                    'variants' => 'Une seule variante peut être désignée comme variante principale.',
                ]);
            }

            // For a simple product or when the user has not chosen explicitly,
            // the first submitted variant becomes the internal default variant.
            $defaultIndex = $defaultIndexes[0] ?? array_key_first($variantsInput);

            if (! (bool) ($variantsInput[$defaultIndex]['is_active'] ?? true)) {
                throw ValidationException::withMessages([
                    'variants.'.$defaultIndex.'.is_active' => 'La variante principale doit être active.',
                ]);
            }

            $assignments = CategoryAttributeTemplate::query()
                ->where('business_domain_version_id', $lockedStore->business_domain_version_id)
                ->where('category_template_id', $category->category_template_id)
                ->with('attributeTemplate')
                ->get()
                ->filter(fn (CategoryAttributeTemplate $assignment): bool => $assignment->attributeTemplate !== null && $assignment->attributeTemplate->is_active)
                ->keyBy(fn (CategoryAttributeTemplate $assignment): string => $assignment->attributeTemplate->code);

            $product = Product::query()->create([
                'store_id' => $lockedStore->id,
                'business_domain_version_id' => $lockedStore->business_domain_version_id,
                'store_category_id' => $category->id,
                'name' => trim($validated['name']),
                'brand' => $validated['brand'] ?? null,
                'description' => $validated['description'] ?? null,
                'status' => Product::STATUS_DRAFT,
            ]);

            $this->persistAttributeValues(
                $product,
                $lockedStore,
                $assignments,
                $validated['attributes'] ?? [],
                'product'
            );

            foreach ($variantsInput as $index => $variantInput) {
                $sku = isset($variantInput['sku']) ? trim((string) $variantInput['sku']) : null;
                if ($sku === '') {
                    $sku = null;
                }

                if ($sku !== null) {
                    $normalizedSku = strtoupper($sku);
                    $duplicateSku = ProductVariant::query()
                        ->where('store_id', $lockedStore->id)
                        ->whereRaw('UPPER(BTRIM(sku)) = ?', [$normalizedSku])
                        ->exists();

                    if ($duplicateSku) {
                        throw ValidationException::withMessages([
                            'variants.'.$index.'.sku' => 'Cette référence SKU existe déjà dans la boutique.',
                        ]);
                    }
                }

                $price = (string) $variantInput['price'];
                if (preg_match('/^\d+(?:\.\d{1,2})?$/D', $price) !== 1) {
                    throw ValidationException::withMessages([
                        'variants.'.$index.'.price' => 'Le prix doit comporter au maximum deux décimales.',
                    ]);
                }

                if ($lockedStore->currency_code === 'XOF' && str_contains($price, '.') && (float) $price !== floor((float) $price)) {
                    throw ValidationException::withMessages([
                        'variants.'.$index.'.price' => 'Le prix en XOF doit être un montant entier, sans fraction.',
                    ]);
                }

                $variant = ProductVariant::query()->create([
                    'product_id' => $product->id,
                    'store_id' => $lockedStore->id,
                    'business_domain_version_id' => $lockedStore->business_domain_version_id,
                    'sku' => $sku,
                    'label' => isset($variantInput['label']) ? trim((string) $variantInput['label']) : null,
                    'price' => $price,
                    'is_default' => $index === $defaultIndex,
                    'is_active' => $variantInput['is_active'] ?? true,
                ]);

                $this->persistAttributeValues(
                    $variant,
                    $lockedStore,
                    $assignments,
                    $variantInput['attributes'] ?? [],
                    'variant'
                );

                foreach ($variantInput['components'] ?? [] as $componentIndex => $componentInput) {
                    $measureValue = $componentInput['measure_value'] ?? null;
                    $measureUnit = isset($componentInput['measure_unit_code']) ? trim((string) $componentInput['measure_unit_code']) : null;

                    if (($measureValue === null) !== ($measureUnit === null || $measureUnit === '')) {
                        throw ValidationException::withMessages([
                            'variants.'.$index.'.components.'.$componentIndex.'.measure_value' => 'La mesure et son unité doivent être renseignées ensemble.',
                        ]);
                    }

                    ProductVariantComponent::query()->create([
                        'product_variant_id' => $variant->id,
                        'store_id' => $lockedStore->id,
                        'business_domain_version_id' => $lockedStore->business_domain_version_id,
                        'component_label' => trim($componentInput['component_label']),
                        'quantity' => $componentInput['quantity'] ?? 1,
                        'measure_value' => $measureValue,
                        'measure_unit_code' => ($measureUnit === '') ? null : $measureUnit,
                        'sort_order' => $componentInput['sort_order'] ?? $componentIndex,
                        'notes' => $componentInput['notes'] ?? null,
                    ]);
                }
            }

            if (($validated['status'] ?? Product::STATUS_DRAFT) === Product::STATUS_ACTIVE) {
                return app(ChangeProductStatus::class)->handle($manager, $product, Product::STATUS_ACTIVE);
            }

            return $product->fresh([
                'store',
                'category',
                'variants.attributeValues.attributeTemplate',
                'variants.components',
                'attributeValues.attributeTemplate',
            ]);
        }, 3);
    }

    /**
     * @param  EloquentCollection<int, CategoryAttributeTemplate>  $assignments
     * @param  array<string, mixed>  $values
     */
    private function persistAttributeValues(
        Product|ProductVariant $target,
        Store $store,
        EloquentCollection $assignments,
        array $values,
        string $scope
    ): void {
        foreach ($values as $code => $rawValue) {
            if (! is_string($code) || ! $assignments->has($code)) {
                throw ValidationException::withMessages([
                    'attributes.'.$code => 'Cette caractéristique n’est pas définie pour la catégorie du produit.',
                ]);
            }

            /** @var CategoryAttributeTemplate $assignment */
            $assignment = $assignments->get($code);
            if ($assignment->value_scope !== $scope) {
                throw ValidationException::withMessages([
                    'attributes.'.$code => 'Cette caractéristique ne peut pas être enregistrée à ce niveau (produit ou variante).',
                ]);
            }

            if ($rawValue === null || $rawValue === '' || $rawValue === []) {
                continue;
            }

            $attribute = $assignment->attributeTemplate;
            [$column, $value] = $this->normalizeAttributeValue($attribute, $rawValue, 'attributes.'.$code);

            $attributes = [
                'store_id' => $store->id,
                'business_domain_version_id' => $store->business_domain_version_id,
                'attribute_template_id' => $attribute->id,
                'value_text' => null,
                'value_integer' => null,
                'value_decimal' => null,
                'value_boolean' => null,
                'value_jsonb' => null,
                $column => $value,
            ];

            if ($target instanceof Product) {
                ProductAttributeValue::query()->create([
                    'product_id' => $target->id,
                    ...$attributes,
                ]);
            } else {
                VariantAttributeValue::query()->create([
                    'product_variant_id' => $target->id,
                    ...$attributes,
                ]);
            }
        }
    }

    /** @return array{0: string, 1: mixed} */
    private function normalizeAttributeValue(AttributeTemplate $attribute, mixed $value, string $errorKey): array
    {
        $invalid = fn (): never => throw ValidationException::withMessages([
            $errorKey => 'La valeur ne correspond pas au type ou aux options de cette caractéristique.',
        ]);

        return match ($attribute->data_type) {
            AttributeTemplate::TYPE_TEXT => is_string($value) && trim($value) !== ''
                ? ['value_text', trim($value)] : $invalid(),
            AttributeTemplate::TYPE_SINGLE_SELECT => is_string($value)
                && in_array($value, array_column($attribute->options ?? [], 'value'), true)
                ? ['value_text', $value] : $invalid(),
            AttributeTemplate::TYPE_INTEGER => (is_int($value) || (is_string($value) && preg_match('/^-?\d+$/D', $value) === 1))
                ? ['value_integer', (int) $value] : $invalid(),
            AttributeTemplate::TYPE_DECIMAL => is_numeric($value) && is_finite((float) $value)
                ? ['value_decimal', $value] : $invalid(),
            AttributeTemplate::TYPE_MEASUREMENT => is_numeric($value) && is_finite((float) $value) && (float) $value > 0
                ? ['value_decimal', $value] : $invalid(),
            AttributeTemplate::TYPE_BOOLEAN => in_array($value, [true, false, 0, 1, '0', '1'], true)
                ? ['value_boolean', filter_var($value, FILTER_VALIDATE_BOOLEAN)] : $invalid(),
            AttributeTemplate::TYPE_MULTI_SELECT => $this->normalizeMultiSelect($attribute, $value, $errorKey),
            default => $invalid(),
        };
    }

    /** @return array{0: string, 1: array<int, string>} */
    private function normalizeMultiSelect(AttributeTemplate $attribute, mixed $value, string $errorKey): array
    {
        $allowed = array_column($attribute->options ?? [], 'value');

        if (! is_array($value) || $value === []) {
            throw ValidationException::withMessages([
                $errorKey => 'Une liste doit contenir au moins une option.',
            ]);
        }

        $selected = [];
        foreach ($value as $item) {
            if (! is_string($item) || ! in_array($item, $allowed, true) || in_array($item, $selected, true)) {
                throw ValidationException::withMessages([
                    $errorKey => 'Une ou plusieurs options sélectionnées sont invalides ou répétées.',
                ]);
            }
            $selected[] = $item;
        }

        return ['value_jsonb', $selected];
    }
}
