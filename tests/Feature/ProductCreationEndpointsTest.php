<?php

namespace Tests\Feature;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use App\Models\StoreCategory;
use App\Models\User;
use App\Services\BusinessDomains\PublishBusinessDomainVersion;
use App\Services\Stores\CreateStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCreationEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_list_only_active_assignable_store_categories(): void
    {
        [$manager, $store, $category] = $this->makeScenario();

        $inactive = $store->categories()
            ->where('code', 'accessories')
            ->firstOrFail();
        StoreCategory::query()->whereKey($inactive->id)->update(['is_active' => false]);

        $this->actingAs($manager)
            ->withSession(['active_store_id' => $store->id])
            ->getJson(route('products.create.categories'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $category->id)
            ->assertJsonPath('data.0.code', $category->code);
    }

    public function test_manager_can_load_the_attribute_schema_for_a_store_category(): void
    {
        [$manager, $store, $category] = $this->makeScenario(withAttribute: true);

        $this->actingAs($manager)
            ->withSession(['active_store_id' => $store->id])
            ->getJson(route('products.create.schema', ['category' => $category->id]))
            ->assertOk()
            ->assertJsonPath('data.category.store_category_id', $category->id)
            ->assertJsonPath('data.category.code', $category->code)
            ->assertJsonPath('data.attributes.product.0.code', 'brand')
            ->assertJsonPath('data.attributes.product.0.is_required', true);
    }

    public function test_guest_cannot_access_product_creation_endpoints(): void
    {
        $this->getJson(route('products.create.categories'))
            ->assertUnauthorized();
    }

    public function test_manager_cannot_load_schema_for_category_from_another_store(): void
    {
        [$manager, $store] = $this->makeScenario();
        $otherStore = app(CreateStore::class)->handle($manager, [
            'business_domain_version_id' => $store->business_domain_version_id,
            'name' => 'Autre boutique',
            'slug' => 'other-' . strtolower(bin2hex(random_bytes(4))),
        ]);
        $otherCategory = $otherStore->categories()->where('is_assignable', true)->firstOrFail();

        $this->actingAs($manager)
            ->withSession(['active_store_id' => $store->id])
            ->getJson(route('products.create.schema', ['category' => $otherCategory->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('store_category_id');
    }

    private function makeScenario(bool $withAttribute = false): array
    {
        $suffix = strtolower(bin2hex(random_bytes(4)));
        $manager = User::factory()->create();

        $domain = BusinessDomain::query()->create([
            'code' => 'product-endpoints-' . $suffix,
            'name' => 'Domaine test',
            'is_active' => true,
        ]);

        $version = BusinessDomainVersion::query()->create([
            'business_domain_id' => $domain->id,
            'version' => '1.0.0',
        ]);

        $categoryTemplate = $version->categoryTemplates()->create([
            'code' => 'products',
            'name' => 'Produits',
            'slug' => 'products',
            'is_assignable' => true,
            'is_active' => true,
        ]);

        $version->categoryTemplates()->create([
            'code' => 'accessories',
            'name' => 'Accessoires',
            'slug' => 'accessories',
            'is_assignable' => true,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        if ($withAttribute) {
            $attribute = $version->attributeTemplates()->create([
                'code' => 'brand',
                'name' => 'Marque',
                'data_type' => AttributeTemplate::TYPE_TEXT,
                'is_active' => true,
            ]);

            $version->categoryAttributeTemplates()->create([
                'category_template_id' => $categoryTemplate->id,
                'attribute_template_id' => $attribute->id,
                'value_scope' => CategoryAttributeTemplate::SCOPE_PRODUCT,
                'is_required' => true,
                'sort_order' => 1,
            ]);
        }

        $version = app(PublishBusinessDomainVersion::class)->handle($version, true);
        $store = app(CreateStore::class)->handle($manager, [
            'business_domain_version_id' => $version->id,
            'name' => 'Boutique test',
            'slug' => 'store-' . $suffix,
        ]);

        $category = $store->categories()
            ->where('category_template_id', $categoryTemplate->id)
            ->firstOrFail();

        return [$manager, $store, $category];
    }
}
