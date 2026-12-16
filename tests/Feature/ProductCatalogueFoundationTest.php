<?php

namespace Tests\Feature;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use App\Models\CategoryTemplate;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\ProductVariant;
use App\Models\ProductVariantComponent;
use App\Models\Store;
use App\Models\StoreCategory;
use App\Models\User;
use App\Models\VariantAttributeValue;
use App\Policies\ProductPolicy;
use App\Services\BusinessDomains\PublishBusinessDomainVersion;
use App\Services\Products\ChangeProductStatus;
use App\Services\Products\CreateProduct;
use App\Services\Stores\CreateStore;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductCatalogueFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_a_simple_draft_product_with_an_internal_default_variant(): void
    {
        [$manager, $store, $category] = $this->makeScenario();

        $product = app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'Mèche X-Pression',
            'variants' => [
                ['price' => 8500],
            ],
        ]);

        $this->assertSame(Product::STATUS_DRAFT, $product->status);
        $this->assertSame(1, $product->variants()->count());
        $this->assertTrue($product->variants()->firstOrFail()->is_default);
        $this->assertDatabaseHas('product_variants', [
            'product_id' => $product->id,
            'is_default' => true,
            'price' => '8500.00',
        ]);
    }

    public function test_creates_active_product_with_typed_attributes_variants_and_pack_components(): void
    {
        [$manager, $store, $category] = $this->makeScenario();

        $product = app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'X-Pression modèle test',
            'brand' => 'X-Pression',
            'status' => 'active',
            'attributes' => [
                'fiber_nature' => 'unconfirmed',
            ],
            'variants' => [[
                'sku' => 'XP-BW-44',
                'label' => 'Body Wave 44 pouces',
                'price' => 12500,
                'attributes' => [
                    'texture_style' => 'body_wave',
                    'length' => 44,
                ],
                'components' => [[
                    'component_label' => 'Lot de mèches',
                    'quantity' => 4,
                    'measure_value' => 44,
                    'measure_unit_code' => 'in',
                ]],
            ]],
        ]);

        $this->assertSame(Product::STATUS_ACTIVE, $product->status);
        $this->assertDatabaseHas('product_attribute_values', [
            'product_id' => $product->id,
            'value_text' => 'unconfirmed',
            'value_integer' => null,
            'value_decimal' => null,
            'value_boolean' => null,
            'value_jsonb' => null,
        ]);
        $this->assertDatabaseHas('variant_attribute_values', [
            'product_variant_id' => $product->variants()->firstOrFail()->id,
            'value_text' => 'body_wave',
        ]);
        $this->assertDatabaseHas('variant_attribute_values', [
            'product_variant_id' => $product->variants()->firstOrFail()->id,
            'value_decimal' => '44.0000',
        ]);
        $this->assertDatabaseHas('product_variant_components', [
            'product_variant_id' => $product->variants()->firstOrFail()->id,
            'component_label' => 'Lot de mèches',
            'quantity' => 4,
            'measure_value' => '44.0000',
            'measure_unit_code' => 'in',
        ]);
    }

    public function test_first_variant_becomes_default_when_none_is_explicitly_selected(): void
    {
        [$manager, $store, $category] = $this->makeScenario();

        $product = app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'Produit avec deux variantes',
            'variants' => [
                ['label' => '12 pouces', 'price' => 8000],
                ['label' => '14 pouces', 'price' => 9000],
            ],
        ]);

        $variants = $product->variants()->orderBy('id')->get();
        $this->assertCount(2, $variants);
        $this->assertTrue($variants[0]->is_default);
        $this->assertFalse($variants[1]->is_default);
    }

    public function test_rejects_more_than_one_default_variant_and_rolls_back(): void
    {
        [$manager, $store, $category] = $this->makeScenario();

        try {
            app(CreateProduct::class)->handle($manager, $store, [
                'store_category_id' => $category->id,
                'name' => 'Défauts multiples',
                'variants' => [
                    ['price' => 1000, 'is_default' => true],
                    ['price' => 2000, 'is_default' => true],
                ],
            ]);
            $this->fail('Deux variantes principales doivent être refusées.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('products', 0);
            $this->assertDatabaseCount('product_variants', 0);
        }
    }

    public function test_creation_rolls_back_when_component_measure_and_unit_are_incomplete(): void
    {
        [$manager, $store, $category] = $this->makeScenario();

        try {
            app(CreateProduct::class)->handle($manager, $store, [
                'store_category_id' => $category->id,
                'name' => 'Composition incomplète',
                'variants' => [[
                    'price' => 4000,
                    'components' => [[
                        'component_label' => 'Lot',
                        'quantity' => 4,
                        'measure_value' => 44,
                    ]],
                ]],
            ]);
            $this->fail('Une mesure sans unité doit être refusée.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('products', 0);
            $this->assertDatabaseCount('product_variants', 0);
            $this->assertDatabaseCount('product_variant_components', 0);
        }
    }

    public function test_creation_rejects_a_category_from_another_store(): void
    {
        [$manager, $storeA, $categoryA, , , $storeB] = $this->makeScenario(withSecondStore: true);
        $categoryB = $storeB->categories()->where('is_assignable', true)->firstOrFail();

        $this->expectException(ValidationException::class);
        app(CreateProduct::class)->handle($manager, $storeA, [
            'store_category_id' => $categoryB->id,
            'name' => 'Catégorie étrangère',
            'variants' => [['price' => 1000]],
        ]);
    }

    public function test_creation_rejects_invalid_price(): void
    {
        [$manager, $store, $category] = $this->makeScenario();

        $this->expectException(ValidationException::class);
        app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'Prix invalide',
            'variants' => [['price' => 0]],
        ]);
    }

    public function test_sku_is_unique_without_case_sensitivity_inside_a_store(): void
    {
        [$manager, $store, $category] = $this->makeScenario();
        $service = app(CreateProduct::class);

        $service->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'Premier produit',
            'variants' => [['sku' => 'ABC-001', 'price' => 1000]],
        ]);

        $this->expectException(ValidationException::class);
        $service->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'Deuxième produit',
            'variants' => [['sku' => ' abc-001 ', 'price' => 1200]],
        ]);
    }

    public function test_xof_price_must_not_contain_a_fraction(): void
    {
        [$manager, $store, $category] = $this->makeScenario(currency: 'XOF');

        $this->expectException(ValidationException::class);
        app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'Prix XOF fractionnaire',
            'variants' => [['price' => '1250.50']],
        ]);
    }

    public function test_price_cannot_exceed_two_decimal_places(): void
    {
        [$manager, $store, $category] = $this->makeScenario(currency: 'EUR');

        $this->expectException(ValidationException::class);
        app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'Prix trop précis',
            'variants' => [['price' => '1250.555']],
        ]);
    }

    public function test_active_product_cannot_be_returned_to_draft(): void
    {
        [$manager, $store, $category] = $this->makeScenario();
        $product = app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'Produit actif',
            'status' => 'active',
            'attributes' => ['fiber_nature' => 'unconfirmed'],
            'variants' => [[
                'price' => 1000,
                'attributes' => ['texture_style' => 'straight'],
            ]],
        ]);

        $this->expectException(ValidationException::class);
        app(ChangeProductStatus::class)->handle($manager, $product, Product::STATUS_DRAFT);
    }

    public function test_rejects_an_attribute_that_is_not_assigned_to_the_category(): void
    {
        [$manager, $store, $category] = $this->makeScenario();

        $this->expectException(ValidationException::class);
        app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'Attribut inconnu',
            'attributes' => ['not_in_catalogue' => 'value'],
            'variants' => [['price' => 1000]],
        ]);
    }

    public function test_rejects_an_attribute_submitted_at_the_wrong_scope(): void
    {
        [$manager, $store, $category] = $this->makeScenario();

        $this->expectException(ValidationException::class);
        app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'Mauvaise portée',
            'attributes' => ['texture_style' => 'body_wave'],
            'variants' => [['price' => 1000]],
        ]);
    }

    public function test_rejects_a_select_value_that_is_not_in_the_template_options(): void
    {
        [$manager, $store, $category] = $this->makeScenario();

        $this->expectException(ValidationException::class);
        app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'Option incorrecte',
            'attributes' => ['fiber_nature' => 'wood'],
            'variants' => [['price' => 1000]],
        ]);
    }

    public function test_activation_requires_product_scope_attributes(): void
    {
        [$manager, $store, $category] = $this->makeScenario();
        $product = app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'Sans nature de fibre',
            'variants' => [['price' => 1000]],
        ]);

        try {
            app(ChangeProductStatus::class)->handle($manager, $product, Product::STATUS_ACTIVE);
            $this->fail('La nature de la fibre est obligatoire à l’activation.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('products', [
                'id' => $product->id,
                'status' => Product::STATUS_DRAFT,
            ]);
        }
    }

    public function test_activation_requires_variant_scope_attributes_on_each_active_variant(): void
    {
        [$manager, $store, $category] = $this->makeScenario();
        $product = app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'Sans texture',
            'attributes' => ['fiber_nature' => 'unconfirmed'],
            'variants' => [['price' => 1000]],
        ]);

        try {
            app(ChangeProductStatus::class)->handle($manager, $product, Product::STATUS_ACTIVE);
            $this->fail('La texture est obligatoire pour chaque variante active.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('products', [
                'id' => $product->id,
                'status' => Product::STATUS_DRAFT,
            ]);
        }
    }

    public function test_archived_product_cannot_be_reactivated(): void
    {
        [$manager, $store, $category] = $this->makeScenario();
        $product = app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'Produit à archiver',
            'attributes' => ['fiber_nature' => 'unconfirmed'],
            'variants' => [['price' => 1000, 'attributes' => ['texture_style' => 'straight']]],
        ]);

        $archived = app(ChangeProductStatus::class)->handle($manager, $product, Product::STATUS_ARCHIVED);
        $this->assertSame(Product::STATUS_ARCHIVED, $archived->status);

        $this->expectException(ValidationException::class);
        app(ChangeProductStatus::class)->handle($manager, $archived, Product::STATUS_ACTIVE);
    }

    public function test_product_policy_allows_only_the_active_store_manager(): void
    {
        [$manager, $store, $category] = $this->makeScenario();
        $outsider = User::factory()->create();
        $product = app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'Produit protégé',
            'variants' => [['price' => 1000]],
        ]);
        $policy = new ProductPolicy();

        $this->assertTrue($policy->viewAny($manager, $store));
        $this->assertTrue($policy->create($manager, $store));
        $this->assertTrue($policy->view($manager, $product));
        $this->assertTrue($policy->update($manager, $product));
        $this->assertFalse($policy->viewAny($outsider, $store));
        $this->assertFalse($policy->view($outsider, $product));
        $this->assertFalse($policy->update($outsider, $product));
        $this->assertFalse($policy->delete($manager, $product));
    }

    public function test_store_currency_defaults_to_xof_and_can_be_configured_at_creation(): void
    {
        [$manager, $store] = $this->makeScenario();
        $this->assertSame('XOF', $store->currency_code);

        [$manager2, $version2] = $this->makeDomainFixture();
        $eurStore = app(CreateStore::class)->handle($manager2, [
            'business_domain_version_id' => $version2->id,
            'name' => 'Boutique Euro',
            'slug' => 'boutique-euro',
            'currency_code' => 'EUR',
        ]);

        $this->assertSame('EUR', $eurStore->currency_code);
    }

    public function test_store_currency_cannot_be_changed_after_a_product_is_created(): void
    {
        [$manager, $store, $category] = $this->makeScenario();
        app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'Produit déjà tarifé',
            'variants' => [['price' => 1000]],
        ]);

        $store->currency_code = 'EUR';
        $this->expectException(ValidationException::class);
        $store->save();
    }

    public function test_database_rejects_a_product_category_pair_from_different_stores(): void
    {
        [$manager, $storeA, $categoryA, , , $storeB] = $this->makeScenario(withSecondStore: true);
        $categoryB = $storeB->categories()->where('is_assignable', true)->firstOrFail();

        $this->expectException(QueryException::class);
        DB::table('products')->insert([
            'store_id' => $storeA->id,
            'business_domain_version_id' => $storeA->business_domain_version_id,
            'store_category_id' => $categoryB->id,
            'name' => 'Produit catégorie étrangère',
            'status' => Product::STATUS_DRAFT,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_database_rejects_a_non_positive_price_even_when_bypassing_eloquent(): void
    {
        [$manager, $store, $category] = $this->makeScenario();
        $product = app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'Produit valide',
            'variants' => [['price' => 1000]],
        ]);
        $variant = $product->variants()->firstOrFail();

        $this->expectException(QueryException::class);
        DB::table('product_variants')->where('id', $variant->id)->update(['price' => 0]);
    }

    public function test_database_rejects_a_second_default_variant_for_the_same_product(): void
    {
        [$manager, $store, $category] = $this->makeScenario();
        $product = app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'Produit et variante principale',
            'variants' => [['price' => 1000]],
        ]);

        $variant = ProductVariant::query()->create([
            'product_id' => $product->id,
            'store_id' => $store->id,
            'business_domain_version_id' => $store->business_domain_version_id,
            'price' => 1200,
            'is_default' => false,
            'is_active' => true,
        ]);

        $this->expectException(QueryException::class);
        DB::table('product_variants')->where('id', $variant->id)->update(['is_default' => true]);
    }

    public function test_database_rejects_a_typed_attribute_value_with_multiple_value_columns(): void
    {
        [$manager, $store, $category] = $this->makeScenario();
        $product = app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'Produit pour test de contrainte',
            'variants' => [['price' => 1000]],
        ]);
        $attribute = AttributeTemplate::query()->where('code', 'fiber_nature')->firstOrFail();

        $this->expectException(QueryException::class);
        DB::table('product_attribute_values')->insert([
            'product_id' => $product->id,
            'store_id' => $store->id,
            'business_domain_version_id' => $store->business_domain_version_id,
            'attribute_template_id' => $attribute->id,
            'value_text' => 'unconfirmed',
            'value_integer' => 1,
            'value_decimal' => null,
            'value_boolean' => null,
            'value_jsonb' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_attribute_value_model_exposes_the_typed_value(): void
    {
        [$manager, $store, $category] = $this->makeScenario();
        $product = app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'Produit avec attribut',
            'attributes' => ['fiber_nature' => 'unconfirmed'],
            'variants' => [['price' => 1000]],
        ]);

        $value = $product->attributeValues()->with('attributeTemplate')->firstOrFail();
        $this->assertInstanceOf(ProductAttributeValue::class, $value);
        $this->assertSame('unconfirmed', $value->getTypedValue());
    }

    public function test_variant_attribute_value_model_exposes_the_typed_measurement(): void
    {
        [$manager, $store, $category] = $this->makeScenario();
        $product = app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'Produit avec longueur',
            'variants' => [[
                'price' => 1000,
                'attributes' => ['length' => 32],
            ]],
        ]);

        $value = $product->variants()->firstOrFail()->attributeValues()
            ->with('attributeTemplate')
            ->whereHas('attributeTemplate', fn ($query) => $query->where('code', 'length'))
            ->firstOrFail();

        $this->assertInstanceOf(VariantAttributeValue::class, $value);
        $this->assertSame('32.0000', $value->getTypedValue());
    }

    public function test_component_model_relationship_is_available_from_variant(): void
    {
        [$manager, $store, $category] = $this->makeScenario();
        $product = app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'Produit composé',
            'variants' => [[
                'price' => 1000,
                'components' => [[
                    'component_label' => 'Lot',
                    'quantity' => 4,
                    'measure_value' => 44,
                    'measure_unit_code' => 'in',
                ]],
            ]],
        ]);

        $component = $product->variants()->firstOrFail()->components()->firstOrFail();
        $this->assertInstanceOf(ProductVariantComponent::class, $component);
        $this->assertSame(4, $component->quantity);
    }

    /** @return array{0: User, 1: Store, 2: StoreCategory, 3?: BusinessDomainVersion, 4?: null, 5?: Store} */
    private function makeScenario(string $currency = 'XOF', bool $withSecondStore = false): array
    {
        [$manager, $version] = $this->makeDomainFixture();
        $store = app(CreateStore::class)->handle($manager, [
            'business_domain_version_id' => $version->id,
            'name' => 'Boutique de test',
            'slug' => 'store-'.strtolower(bin2hex(random_bytes(4))),
            'currency_code' => $currency,
        ]);
        $category = $store->categories()->where('is_assignable', true)->firstOrFail();

        $result = [$manager, $store, $category, $version];
        if ($withSecondStore) {
            $secondStore = app(CreateStore::class)->handle($manager, [
                'business_domain_version_id' => $version->id,
                'name' => 'Deuxième boutique',
                'slug' => 'store-'.strtolower(bin2hex(random_bytes(4))),
                'currency_code' => $currency,
            ]);
            $result[] = null;
            $result[] = $secondStore;
        }

        return $result;
    }

    /** @return array{0: User, 1: BusinessDomainVersion} */
    private function makeDomainFixture(): array
    {
        $suffix = strtolower(bin2hex(random_bytes(4)));
        $manager = User::factory()->create();
        $domain = BusinessDomain::query()->create([
            'code' => 'haircare-'.$suffix,
            'name' => 'Domaine capillaire '.$suffix,
            'is_active' => true,
        ]);
        $version = BusinessDomainVersion::query()->create([
            'business_domain_id' => $domain->id,
            'version' => '1.0.0',
            'status' => BusinessDomainVersion::STATUS_DRAFT,
            'is_default_for_new_stores' => false,
        ]);

        $root = CategoryTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'parent_id' => null,
            'code' => 'hair-extensions',
            'name' => 'Mèches et extensions',
            'slug' => 'meches-et-extensions',
            'sort_order' => 1,
            'is_assignable' => false,
            'is_active' => true,
        ]);
        $category = CategoryTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'parent_id' => $root->id,
            'code' => 'crochet-braids',
            'name' => 'Mèches pour crochet',
            'slug' => 'meches-pour-crochet',
            'sort_order' => 1,
            'is_assignable' => true,
            'is_active' => true,
        ]);

        $fiber = AttributeTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'code' => 'fiber_nature',
            'name' => 'Nature de la fibre',
            'data_type' => AttributeTemplate::TYPE_SINGLE_SELECT,
            'options' => [
                ['value' => 'human_hair', 'label' => 'Cheveux humains'],
                ['value' => 'synthetic', 'label' => 'Fibre synthétique'],
                ['value' => 'mixed', 'label' => 'Mélange'],
                ['value' => 'unconfirmed', 'label' => 'Non confirmé'],
            ],
            'is_active' => true,
        ]);
        $texture = AttributeTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'code' => 'texture_style',
            'name' => 'Texture / style',
            'data_type' => AttributeTemplate::TYPE_SINGLE_SELECT,
            'options' => [
                ['value' => 'body_wave', 'label' => 'Body Wave'],
                ['value' => 'straight', 'label' => 'Straight'],
            ],
            'is_active' => true,
        ]);
        $length = AttributeTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'code' => 'length',
            'name' => 'Longueur',
            'data_type' => AttributeTemplate::TYPE_MEASUREMENT,
            'unit_code' => 'in',
            'is_active' => true,
        ]);

        CategoryAttributeTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'category_template_id' => $category->id,
            'attribute_template_id' => $fiber->id,
            'value_scope' => CategoryAttributeTemplate::SCOPE_PRODUCT,
            'is_required' => true,
            'sort_order' => 1,
        ]);
        CategoryAttributeTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'category_template_id' => $category->id,
            'attribute_template_id' => $texture->id,
            'value_scope' => CategoryAttributeTemplate::SCOPE_VARIANT,
            'is_required' => true,
            'sort_order' => 2,
        ]);
        CategoryAttributeTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'category_template_id' => $category->id,
            'attribute_template_id' => $length->id,
            'value_scope' => CategoryAttributeTemplate::SCOPE_VARIANT,
            'is_required' => false,
            'sort_order' => 3,
        ]);

        $version = app(PublishBusinessDomainVersion::class)->handle($version, true);

        return [$manager, $version];
    }
}
