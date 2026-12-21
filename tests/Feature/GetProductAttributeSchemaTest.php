<?php

namespace Tests\Feature;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use App\Models\CategoryTemplate;
use App\Models\Store;
use App\Models\StoreCategory;
use App\Models\User;
use App\Services\BusinessDomains\PublishBusinessDomainVersion;
use App\Services\Products\GetProductAttributeSchema;
use App\Services\Stores\CreateStore;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GetProductAttributeSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_active_attributes_grouped_by_product_and_variant_scope(): void
    {
        [$manager, $store, $category, $attributes] = $this->makeScenario();

        $schema = app(GetProductAttributeSchema::class)->handle($manager, $store, $category);

        $this->assertSame([
            'store_category_id' => $category->id,
            'category_template_id' => $category->category_template_id,
            'code' => $category->code,
            'name' => $category->name,
        ], $schema['category']);

        $this->assertCount(2, $schema['attributes']['product']);

        $this->assertSame(
            ['brand', 'internal_note'],
            array_column($schema['attributes']['product'], 'code')
        );
        $this->assertCount(2, $schema['attributes']['variant']);

        $productAttribute = $schema['attributes']['product'][0];
        $this->assertSame($attributes['brand']->id, $productAttribute['id']);
        $this->assertSame('brand', $productAttribute['code']);
        $this->assertSame(AttributeTemplate::TYPE_TEXT, $productAttribute['data_type']);
        $this->assertTrue($productAttribute['is_required']);
        $this->assertSame(CategoryAttributeTemplate::SCOPE_PRODUCT, $productAttribute['value_scope']);

        $variantAttributes = $schema['attributes']['variant'];
        $this->assertSame(['texture', 'length'], array_column($variantAttributes, 'code'));
        $this->assertFalse($variantAttributes[0]['is_required']);
        $this->assertSame('single_select', $variantAttributes[0]['data_type']);
        $this->assertSame(
            ['straight', 'curly'],
            array_column($variantAttributes[0]['options'], 'value')
        );

        $this->assertSame(
            ['Lisse', 'Bouclé'],
            array_column($variantAttributes[0]['options'], 'label')
        );
        $this->assertSame('cm', $variantAttributes[1]['unit_code']);
    }

    public function test_it_returns_empty_groups_when_the_category_has_no_assignments(): void
    {
        [$manager, $store, $category] = $this->makeScenario(withAssignments: false);

        $schema = app(GetProductAttributeSchema::class)->handle($manager, $store, $category->id);

        $this->assertSame([], $schema['attributes']['product']);
        $this->assertSame([], $schema['attributes']['variant']);
    }

    public function test_it_excludes_inactive_attribute_templates(): void
    {
        [$manager, $store, $category, $attributes] = $this->makeScenario();

        DB::table('attribute_templates')
            ->where('id', $attributes['inactive']->id)
            ->update(['is_active' => false]);

        $schema = app(GetProductAttributeSchema::class)->handle($manager, $store, $category);
        $codes = [
            ...array_column($schema['attributes']['product'], 'code'),
            ...array_column($schema['attributes']['variant'], 'code'),
        ];

        $this->assertNotContains('internal_note', $codes);
    }

    public function test_it_rejects_a_category_from_another_store(): void
    {
        [$manager, $storeA] = $this->makeScenario();
        $storeB = app(CreateStore::class)->handle($manager, [
            'business_domain_version_id' => $storeA->business_domain_version_id,
            'name' => 'Deuxième boutique',
            'slug' => 'second-store-' . strtolower(bin2hex(random_bytes(4))),
        ]);
        $categoryB = $storeB->categories()
            ->where('is_assignable', true)
            ->firstOrFail();

        try {
            app(GetProductAttributeSchema::class)->handle($manager, $storeA, $categoryB);
            $this->fail('Une catégorie d’une autre boutique doit être refusée.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('store_category_id', $exception->errors());
        }
    }

    public function test_it_rejects_an_inactive_or_non_selectable_store_category(): void
    {
        [$manager, $store, $category] = $this->makeScenario();
        $service = app(GetProductAttributeSchema::class);

        DB::table('store_categories')
            ->where('id', $category->id)
            ->update(['is_active' => false]);

        try {
            $service->handle($manager, $store, $category->id);
            $this->fail('Une catégorie locale inactive doit être refusée.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('store_category_id', $exception->errors());
        }

        DB::table('store_categories')
            ->where('id', $category->id)
            ->update(['is_active' => true, 'is_assignable' => false]);

        try {
            $service->handle($manager, $store, $category->id);
            $this->fail('Une catégorie locale non sélectionnable doit être refusée.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('store_category_id', $exception->errors());
        }
    }

    public function test_it_rejects_a_user_without_an_active_manager_membership(): void
    {
        [$manager, $store, $category] = $this->makeScenario();
        $outsider = User::factory()->create();

        $this->expectException(AuthorizationException::class);
        app(GetProductAttributeSchema::class)->handle($outsider, $store, $category);
    }

    /**
     * @return array{0: User, 1: Store, 2: StoreCategory, 3: array<string, AttributeTemplate>}
     */
    private function makeScenario(bool $withAssignments = true): array
    {
        $suffix = strtolower(bin2hex(random_bytes(4)));
        $manager = User::factory()->create();
        $domain = BusinessDomain::query()->create([
            'code' => 'catalogue-' . $suffix,
            'name' => 'Domaine catalogue ' . $suffix,
            'is_active' => true,
        ]);
        $version = BusinessDomainVersion::query()->create([
            'business_domain_id' => $domain->id,
            'version' => '1.0.0',
        ]);

        $categoryTemplate = CategoryTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'code' => 'products',
            'name' => 'Produits',
            'slug' => 'products',
            'is_assignable' => true,
            'is_active' => true,
        ]);

        $attributes = [];
        if ($withAssignments) {
            $attributes['brand'] = $version->attributeTemplates()->create([
                'code' => 'brand',
                'name' => 'Marque',
                'description' => 'Marque commerciale.',
                'data_type' => AttributeTemplate::TYPE_TEXT,
                'is_active' => true,
            ]);
            $attributes['texture'] = $version->attributeTemplates()->create([
                'code' => 'texture',
                'name' => 'Texture',
                'data_type' => AttributeTemplate::TYPE_SINGLE_SELECT,
                'options' => [
                    ['value' => 'straight', 'label' => 'Lisse'],
                    ['value' => 'curly', 'label' => 'Bouclé'],
                ],
                'is_active' => true,
            ]);
            $attributes['length'] = $version->attributeTemplates()->create([
                'code' => 'length',
                'name' => 'Longueur',
                'data_type' => AttributeTemplate::TYPE_MEASUREMENT,
                'unit_code' => 'cm',
                'is_active' => true,
            ]);
            $attributes['inactive'] = $version->attributeTemplates()->create([
                'code' => 'internal_note',
                'name' => 'Note interne',
                'data_type' => AttributeTemplate::TYPE_TEXT,
                'is_active' => true,
            ]);

            $this->makeAssignment($version, $categoryTemplate, $attributes['brand'], [
                'value_scope' => CategoryAttributeTemplate::SCOPE_PRODUCT,
                'is_required' => true,
                'sort_order' => 1,
            ]);
            $this->makeAssignment($version, $categoryTemplate, $attributes['texture'], [
                'value_scope' => CategoryAttributeTemplate::SCOPE_VARIANT,
                'is_required' => false,
                'sort_order' => 2,
            ]);
            $this->makeAssignment($version, $categoryTemplate, $attributes['length'], [
                'value_scope' => CategoryAttributeTemplate::SCOPE_VARIANT,
                'is_required' => true,
                'sort_order' => 3,
            ]);
            $this->makeAssignment($version, $categoryTemplate, $attributes['inactive'], [
                'value_scope' => CategoryAttributeTemplate::SCOPE_PRODUCT,
                'is_required' => false,
                'sort_order' => 4,
            ]);
        }

        $version = app(PublishBusinessDomainVersion::class)->handle($version, true);
        $store = app(CreateStore::class)->handle($manager, [
            'business_domain_version_id' => $version->id,
            'name' => 'Boutique de test',
            'slug' => 'store-' . $suffix,
        ]);
        $category = $store->categories()
            ->where('category_template_id', $categoryTemplate->id)
            ->firstOrFail();

        return [$manager, $store, $category, $attributes];
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function makeAssignment(
        BusinessDomainVersion $version,
        CategoryTemplate $category,
        AttributeTemplate $attribute,
        array $settings,
    ): CategoryAttributeTemplate {
        return $version->categoryAttributeTemplates()->create([
            'category_template_id' => $category->id,
            'attribute_template_id' => $attribute->id,
            ...$settings,
        ]);
    }
}
