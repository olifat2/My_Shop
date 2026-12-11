<?php

namespace Tests\Feature;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use App\Models\CategoryTemplate;
use Database\Seeders\HaircareAttributeSeeder;
use Database\Seeders\HaircareDomainSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class HaircareAttributeFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(HaircareDomainSeeder::class);
        $this->seed(HaircareAttributeSeeder::class);
    }

    public function test_haircare_seeder_creates_the_attribute_catalogue_and_category_assignments(): void
    {
        $version = $this->haircareVersion();

        $this->assertSame(15, $version->attributeTemplates()->count());
        $this->assertSame(16, CategoryTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->where('is_assignable', true)
            ->count());
        $this->assertSame(87, $version->categoryAttributeTemplates()->count());
    }

    public function test_net_weight_is_optional_and_available_for_lacquers_and_gloss_sprays(): void
    {
        $version = $this->haircareVersion();
        $weight = $version->attributeTemplates()->where('code', 'net_weight')->firstOrFail();

        $this->assertSame(AttributeTemplate::TYPE_MEASUREMENT, $weight->data_type);
        $this->assertSame('g', $weight->unit_code);
        $this->assertSame(14, $weight->categoryAssignments()->count());
        $this->assertFalse($weight->categoryAssignments()->where('is_required', true)->exists());

        $expected = ['laques-et-fixateurs', 'sprays-brillance-glossifiants'];
        foreach ($expected as $categoryCode) {
            $category = CategoryTemplate::query()
                ->where('business_domain_version_id', $version->id)
                ->where('code', $categoryCode)
                ->firstOrFail();

            $this->assertTrue($category->attributeAssignments()
                ->where('attribute_template_id', $weight->id)
                ->where('value_scope', 'variant')
                ->exists());
        }
    }

    public function test_fiber_nature_is_product_scoped_and_texture_style_is_variant_scoped(): void
    {
        $version = $this->haircareVersion();
        $fiberNature = $version->attributeTemplates()->where('code', 'fiber_nature')->firstOrFail();
        $textureStyle = $version->attributeTemplates()->where('code', 'texture_style')->firstOrFail();

        $this->assertSame(4, $fiberNature->categoryAssignments()->count());
        $this->assertSame(4, $textureStyle->categoryAssignments()->count());
        $this->assertSame(4, $fiberNature->categoryAssignments()->where('value_scope', 'product')->where('is_required', true)->count());
        $this->assertSame(4, $textureStyle->categoryAssignments()->where('value_scope', 'variant')->where('is_required', false)->count());
        $this->assertSame(0, $textureStyle->categoryAssignments()->where('value_scope', 'product')->count());
    }

    public function test_attributes_can_be_reused_by_multiple_categories(): void
    {
        $version = $this->haircareVersion();
        $netWeight = $version->attributeTemplates()->where('code', 'net_weight')->firstOrFail();

        $this->assertGreaterThan(1, $netWeight->categories()->count());
    }

    public function test_attribute_code_is_unique_inside_a_domain_version(): void
    {
        $version = $this->haircareVersion();

        $this->expectException(QueryException::class);

        AttributeTemplate::create([
            'business_domain_version_id' => $version->id,
            'code' => 'net_weight',
            'name' => 'Autre poids net',
            'data_type' => AttributeTemplate::TYPE_MEASUREMENT,
            'unit_code' => 'g',
            'options' => null,
            'is_active' => true,
        ]);
    }

    public function test_database_rejects_an_unknown_attribute_data_type(): void
    {
        $version = $this->haircareVersion();

        $this->expectException(QueryException::class);

        DB::table('attribute_templates')->insert([
            'business_domain_version_id' => $version->id,
            'code' => 'invalid_data_type',
            'name' => 'Type invalide',
            'data_type' => 'unknown_type',
            'unit_code' => null,
            'options' => null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_database_requires_a_unit_for_measurements(): void
    {
        $version = $this->haircareVersion();

        $this->expectException(QueryException::class);

        DB::table('attribute_templates')->insert([
            'business_domain_version_id' => $version->id,
            'code' => 'measurement_without_unit',
            'name' => 'Mesure sans unité',
            'data_type' => AttributeTemplate::TYPE_MEASUREMENT,
            'unit_code' => null,
            'options' => null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_database_rejects_options_for_a_non_choice_type(): void
    {
        $version = $this->haircareVersion();

        $this->expectException(QueryException::class);

        DB::table('attribute_templates')->insert([
            'business_domain_version_id' => $version->id,
            'code' => 'text_with_options',
            'name' => 'Texte avec options',
            'data_type' => AttributeTemplate::TYPE_TEXT,
            'unit_code' => null,
            'options' => json_encode([['value' => 'x', 'label' => 'X']], JSON_THROW_ON_ERROR),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_database_rejects_an_invalid_value_scope(): void
    {
        $version = $this->haircareVersion();
        $category = CategoryTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->where('code', 'shampoings')
            ->firstOrFail();
        $attribute = $version->attributeTemplates()->where('code', 'fiber_nature')->firstOrFail();

        $this->expectException(QueryException::class);

        DB::table('category_attribute_templates')->insert([
            'business_domain_version_id' => $version->id,
            'category_template_id' => $category->id,
            'attribute_template_id' => $attribute->id,
            'value_scope' => 'store',
            'is_required' => false,
            'sort_order' => 99,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_measurement_attribute_requires_a_unit(): void
    {
        $version = $this->haircareVersion();

        $this->expectException(ValidationException::class);

        AttributeTemplate::create([
            'business_domain_version_id' => $version->id,
            'code' => 'custom_measure',
            'name' => 'Mesure personnalisée',
            'data_type' => AttributeTemplate::TYPE_MEASUREMENT,
            'unit_code' => null,
            'options' => null,
        ]);
    }

    public function test_non_measurement_attribute_cannot_have_a_unit(): void
    {
        $version = $this->haircareVersion();

        $this->expectException(ValidationException::class);

        AttributeTemplate::create([
            'business_domain_version_id' => $version->id,
            'code' => 'custom_text',
            'name' => 'Texte personnalisé',
            'data_type' => AttributeTemplate::TYPE_TEXT,
            'unit_code' => 'g',
            'options' => null,
        ]);
    }

    public function test_choice_attribute_requires_valid_non_empty_options(): void
    {
        $version = $this->haircareVersion();

        $this->expectException(ValidationException::class);

        AttributeTemplate::create([
            'business_domain_version_id' => $version->id,
            'code' => 'custom_choice',
            'name' => 'Choix personnalisé',
            'data_type' => AttributeTemplate::TYPE_SINGLE_SELECT,
            'unit_code' => null,
            'options' => [],
        ]);
    }

    public function test_non_choice_attribute_cannot_have_options(): void
    {
        $version = $this->haircareVersion();

        $this->expectException(ValidationException::class);

        AttributeTemplate::create([
            'business_domain_version_id' => $version->id,
            'code' => 'custom_text_with_options',
            'name' => 'Texte avec options',
            'data_type' => AttributeTemplate::TYPE_TEXT,
            'unit_code' => null,
            'options' => [['value' => 'one', 'label' => 'One']],
        ]);
    }

    public function test_choice_option_values_must_be_unique(): void
    {
        $version = $this->haircareVersion();

        $this->expectException(ValidationException::class);

        AttributeTemplate::create([
            'business_domain_version_id' => $version->id,
            'code' => 'custom_choice',
            'name' => 'Choix personnalisé',
            'data_type' => AttributeTemplate::TYPE_SINGLE_SELECT,
            'unit_code' => null,
            'options' => [
                ['value' => 'same', 'label' => 'Premier'],
                ['value' => 'same', 'label' => 'Second'],
            ],
        ]);
    }

    public function test_only_assignable_categories_can_receive_attributes(): void
    {
        $version = $this->haircareVersion();
        $root = CategoryTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->whereNull('parent_id')
            ->firstOrFail();
        $attribute = $version->attributeTemplates()->where('code', 'net_weight')->firstOrFail();

        $this->expectException(ValidationException::class);

        CategoryAttributeTemplate::create([
            'business_domain_version_id' => $version->id,
            'category_template_id' => $root->id,
            'attribute_template_id' => $attribute->id,
            'value_scope' => CategoryAttributeTemplate::SCOPE_VARIANT,
            'is_required' => false,
        ]);
    }

    public function test_same_attribute_cannot_be_assigned_twice_to_the_same_category(): void
    {
        $version = $this->haircareVersion();
        $category = CategoryTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->where('code', 'laques-et-fixateurs')
            ->firstOrFail();
        $attribute = $version->attributeTemplates()->where('code', 'net_weight')->firstOrFail();

        $this->expectException(QueryException::class);

        CategoryAttributeTemplate::create([
            'business_domain_version_id' => $version->id,
            'category_template_id' => $category->id,
            'attribute_template_id' => $attribute->id,
            'value_scope' => CategoryAttributeTemplate::SCOPE_VARIANT,
            'is_required' => false,
        ]);
    }

    public function test_database_rejects_assignment_from_another_domain_version(): void
    {
        $version = $this->haircareVersion();
        $domain = BusinessDomain::query()->where('code', 'haircare')->firstOrFail();
        $otherVersion = BusinessDomainVersion::create([
            'business_domain_id' => $domain->id,
            'version' => '1.1.0',
            'status' => BusinessDomainVersion::STATUS_DRAFT,
            'is_default_for_new_stores' => false,
        ]);
        $categoryFromV1 = CategoryTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->where('code', 'laques-et-fixateurs')
            ->firstOrFail();
        $attributeFromV2 = AttributeTemplate::create([
            'business_domain_version_id' => $otherVersion->id,
            'code' => 'local_test_attribute',
            'name' => 'Attribut local de test',
            'data_type' => AttributeTemplate::TYPE_TEXT,
            'unit_code' => null,
            'options' => null,
        ]);

        $this->expectException(QueryException::class);

        DB::table('category_attribute_templates')->insert([
            'business_domain_version_id' => $otherVersion->id,
            'category_template_id' => $categoryFromV1->id,
            'attribute_template_id' => $attributeFromV2->id,
            'value_scope' => CategoryAttributeTemplate::SCOPE_PRODUCT,
            'is_required' => false,
            'sort_order' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_attributes_and_assignments_are_immutable_after_publication(): void
    {
        $version = $this->haircareVersion();
        $version->status = BusinessDomainVersion::STATUS_PUBLISHED;
        $version->published_at = now();
        $version->save();

        $attribute = $version->attributeTemplates()->where('code', 'net_weight')->firstOrFail();
        $attribute->name = 'Poids modifié';

        try {
            $attribute->save();
            $this->fail('Une caractéristique d’une version publiée ne devrait pas être modifiable.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $assignment = $version->categoryAttributeTemplates()->firstOrFail();
        $assignment->sort_order = $assignment->sort_order + 1;

        $this->expectException(ValidationException::class);
        $assignment->save();
    }

    public function test_seeder_is_idempotent(): void
    {
        $version = $this->haircareVersion();
        $beforeAttributes = $version->attributeTemplates()->count();
        $beforeAssignments = $version->categoryAttributeTemplates()->count();

        $this->seed(HaircareAttributeSeeder::class);

        $this->assertSame($beforeAttributes, $version->attributeTemplates()->count());
        $this->assertSame($beforeAssignments, $version->categoryAttributeTemplates()->count());
    }

    public function test_seeder_does_not_modify_a_published_attribute_configuration(): void
    {
        $version = $this->haircareVersion();
        $attribute = $version->attributeTemplates()->where('code', 'net_weight')->firstOrFail();
        $attribute->name = 'Poids net personnalisé avant publication';
        $attribute->save();

        $version->status = BusinessDomainVersion::STATUS_PUBLISHED;
        $version->published_at = now();
        $version->save();

        $this->seed(HaircareAttributeSeeder::class);

        $this->assertSame(
            'Poids net personnalisé avant publication',
            $version->attributeTemplates()->where('code', 'net_weight')->value('name')
        );
    }

    private function haircareVersion(): BusinessDomainVersion
    {
        $domain = BusinessDomain::query()->where('code', 'haircare')->firstOrFail();

        return BusinessDomainVersion::query()
            ->where('business_domain_id', $domain->id)
            ->where('version', '1.0.0')
            ->firstOrFail();
    }
}
