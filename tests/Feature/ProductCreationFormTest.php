<?php

namespace Tests\Feature;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use App\Models\Product;
use App\Models\User;
use App\Services\BusinessDomains\PublishBusinessDomainVersion;
use App\Services\Stores\CreateStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCreationFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_manager_can_open_the_mobile_friendly_product_creation_form(): void
    {
        [$manager, $store] = $this->makeScenario();

        $this->actingAs($manager)
            ->withSession(['active_store_id' => $store->id])
            ->get(route('products.create'))
            ->assertOk()
            ->assertSee('Ajouter un produit')
            ->assertSee('Caractéristiques du produit')
            ->assertSee('Ajouter une variante')
            ->assertSee(route('products.store'));
    }

    public function test_manager_can_create_a_draft_product_with_a_variant_and_product_attribute(): void
    {
        [$manager, $store, $category] = $this->makeScenario(withAttribute: true);

        $this->actingAs($manager)
            ->withSession(['active_store_id' => $store->id])
            ->post(route('products.store'), [
                'store_category_id' => $category->id,
                'name' => 'Shampooing hydratant',
                'brand' => 'MyBrand',
                'description' => 'Description de test',
                'attributes' => ['brand_note' => 'Formule douce'],
                'variants' => [[
                    'sku' => 'SHAMP-001',
                    'label' => 'Format standard',
                    'price' => '2500',
                    'is_default' => '1',
                ]],
            ])
            ->assertRedirect(route('products.create'))
            ->assertSessionHas('status');

        $product = Product::query()->where('store_id', $store->id)->where('name', 'Shampooing hydratant')->firstOrFail();
        $this->assertSame(Product::STATUS_DRAFT, $product->status);
        $this->assertSame($category->id, $product->store_category_id);
        $this->assertDatabaseHas('product_variants', [
            'product_id' => $product->id,
            'sku' => 'SHAMP-001',
            'price' => '2500.00',
            'is_default' => true,
        ]);
        $this->assertDatabaseHas('product_attribute_values', [
            'product_id' => $product->id,
            'value_text' => 'Formule douce',
        ]);
    }

    public function test_product_creation_rejects_a_category_outside_the_active_store(): void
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
            ->from(route('products.create'))
            ->post(route('products.store'), [
                'store_category_id' => $otherCategory->id,
                'name' => 'Produit invalide',
                'variants' => [['price' => '1000']],
            ])
            ->assertRedirect(route('products.create'))
            ->assertSessionHasErrors('store_category_id');

        $this->assertDatabaseMissing('products', ['store_id' => $store->id, 'name' => 'Produit invalide']);
    }

    public function test_guest_cannot_open_the_product_creation_form(): void
    {
        $this->get(route('products.create'))->assertRedirect(route('login'));
    }

    private function makeScenario(bool $withAttribute = false): array
    {
        $suffix = strtolower(bin2hex(random_bytes(4)));
        $manager = User::factory()->create();
        $domain = BusinessDomain::query()->create([
            'code' => 'product-form-' . $suffix,
            'name' => 'Domaine de formulaire',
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

        if ($withAttribute) {
            $attribute = $version->attributeTemplates()->create([
                'code' => 'brand_note',
                'name' => 'Information sur la formule',
                'data_type' => AttributeTemplate::TYPE_TEXT,
                'is_active' => true,
            ]);
            $version->categoryAttributeTemplates()->create([
                'category_template_id' => $categoryTemplate->id,
                'attribute_template_id' => $attribute->id,
                'value_scope' => CategoryAttributeTemplate::SCOPE_PRODUCT,
                'is_required' => false,
                'sort_order' => 1,
            ]);
        }

        $version = app(PublishBusinessDomainVersion::class)->handle($version, true);
        $store = app(CreateStore::class)->handle($manager, [
            'business_domain_version_id' => $version->id,
            'name' => 'Boutique du formulaire',
            'slug' => 'store-' . $suffix,
        ]);
        $category = $store->categories()->where('category_template_id', $categoryTemplate->id)->firstOrFail();
        return [$manager, $store, $category];
    }
}
