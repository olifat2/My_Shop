<?php

namespace Tests\Feature;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use App\Models\CategoryTemplate;
use App\Services\BusinessDomains\PublishBusinessDomainVersion;
use App\Services\BusinessDomains\SaveDraftCategoryAttributeAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SaveDraftCategoryAttributeAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_assigns_an_attribute_to_a_category_with_default_settings(): void
    {
        $version = $this->makeDraftVersion();
        $category = $this->makeCategory($version);
        $attribute = $this->makeAttribute($version);

        $assignment = app(SaveDraftCategoryAttributeAssignment::class)->assign($category, $attribute);

        $this->assertModelExists($assignment);
        $this->assertSame($version->id, $assignment->business_domain_version_id);
        $this->assertSame($category->id, $assignment->category_template_id);
        $this->assertSame($attribute->id, $assignment->attribute_template_id);
        $this->assertSame(CategoryAttributeTemplate::SCOPE_PRODUCT, $assignment->value_scope);
        $this->assertFalse($assignment->is_required);
        $this->assertSame(0, $assignment->sort_order);
    }

    public function test_it_assigns_a_required_variant_attribute_with_a_custom_order(): void
    {
        $version = $this->makeDraftVersion();
        $category = $this->makeCategory($version);
        $attribute = $this->makeAttribute($version);

        $assignment = app(SaveDraftCategoryAttributeAssignment::class)->assign($category, $attribute, [
            'value_scope' => CategoryAttributeTemplate::SCOPE_VARIANT,
            'is_required' => true,
            'sort_order' => 7,
        ]);

        $this->assertSame(CategoryAttributeTemplate::SCOPE_VARIANT, $assignment->value_scope);
        $this->assertTrue($assignment->is_required);
        $this->assertSame(7, $assignment->sort_order);
    }

    public function test_it_updates_assignment_settings_without_changing_its_targets(): void
    {
        $version = $this->makeDraftVersion();
        $category = $this->makeCategory($version);
        $attribute = $this->makeAttribute($version);
        $assignment = $this->makeAssignment($version, $category, $attribute);

        $updated = app(SaveDraftCategoryAttributeAssignment::class)->update($assignment, [
            'value_scope' => CategoryAttributeTemplate::SCOPE_VARIANT,
            'is_required' => true,
            'sort_order' => 4,
        ]);

        $this->assertSame($category->id, $updated->category_template_id);
        $this->assertSame($attribute->id, $updated->attribute_template_id);
        $this->assertSame(CategoryAttributeTemplate::SCOPE_VARIANT, $updated->value_scope);
        $this->assertTrue($updated->is_required);
        $this->assertSame(4, $updated->sort_order);
    }

    public function test_it_unassigns_an_attribute_without_deleting_the_category_or_attribute(): void
    {
        $version = $this->makeDraftVersion();
        $category = $this->makeCategory($version);
        $attribute = $this->makeAttribute($version);
        $assignment = $this->makeAssignment($version, $category, $attribute);

        app(SaveDraftCategoryAttributeAssignment::class)->unassign($assignment);

        $this->assertDatabaseMissing('category_attribute_templates', ['id' => $assignment->id]);
        $this->assertDatabaseHas('category_templates', ['id' => $category->id]);
        $this->assertDatabaseHas('attribute_templates', ['id' => $attribute->id]);
    }

    public function test_it_rejects_a_duplicate_assignment(): void
    {
        $version = $this->makeDraftVersion();
        $category = $this->makeCategory($version);
        $attribute = $this->makeAttribute($version);
        $this->makeAssignment($version, $category, $attribute);

        try {
            app(SaveDraftCategoryAttributeAssignment::class)->assign($category, $attribute);
            $this->fail('Une caractéristique ne peut être associée qu’une seule fois à une catégorie dans une version.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('attribute_template_id', $exception->errors());
        }

        $this->assertSame(1, $version->categoryAttributeTemplates()->count());
    }

    public function test_it_rejects_a_non_selectable_category(): void
    {
        $version = $this->makeDraftVersion();
        $category = $this->makeCategory($version, ['is_assignable' => false]);
        $attribute = $this->makeAttribute($version);

        try {
            app(SaveDraftCategoryAttributeAssignment::class)->assign($category, $attribute);
            $this->fail('Une famille non sélectionnable ne doit pas recevoir de caractéristique.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('category_template_id', $exception->errors());
        }

        $this->assertSame(0, $version->categoryAttributeTemplates()->count());
    }

    public function test_it_rejects_inactive_categories_and_attributes(): void
    {
        $version = $this->makeDraftVersion();
        $inactiveCategory = $this->makeCategory($version, ['is_active' => false]);
        $activeCategory = $this->makeCategory($version, ['code' => 'second-category', 'slug' => 'second-category']);
        $inactiveAttribute = $this->makeAttribute($version, ['is_active' => false]);

        try {
            app(SaveDraftCategoryAttributeAssignment::class)->assign(
                $inactiveCategory,
                $this->makeAttribute($version, ['code' => 'second-attribute'])
            );
            $this->fail('Une catégorie inactive ne doit pas recevoir de caractéristique.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('category_template_id', $exception->errors());
        }

        try {
            app(SaveDraftCategoryAttributeAssignment::class)->assign($activeCategory, $inactiveAttribute);
            $this->fail('Une caractéristique inactive ne doit pas être associée.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('attribute_template_id', $exception->errors());
        }

        $this->assertSame(0, $version->categoryAttributeTemplates()->count());
    }

    public function test_it_rejects_targets_from_different_versions(): void
    {
        $version = $this->makeDraftVersion('1.0.0');
        $otherVersion = $version->domain()->firstOrFail()->versions()->create(['version' => '1.1.0']);
        $category = $this->makeCategory($version);
        $attribute = $this->makeAttribute($otherVersion);

        try {
            app(SaveDraftCategoryAttributeAssignment::class)->assign($category, $attribute);
            $this->fail('Une catégorie et une caractéristique de versions différentes ne doivent pas être associées.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('attribute_template_id', $exception->errors());
        }

        $this->assertSame(0, $version->categoryAttributeTemplates()->count());
    }

    public function test_it_rejects_invalid_scope_and_negative_sort_order(): void
    {
        $version = $this->makeDraftVersion();
        $category = $this->makeCategory($version);
        $attribute = $this->makeAttribute($version);

        try {
            app(SaveDraftCategoryAttributeAssignment::class)->assign($category, $attribute, [
                'value_scope' => 'warehouse',
            ]);
            $this->fail('Un niveau d’application inconnu doit être refusé.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('value_scope', $exception->errors());
        }

        try {
            app(SaveDraftCategoryAttributeAssignment::class)->assign($category, $attribute, [
                'sort_order' => -1,
            ]);
            $this->fail('Un ordre négatif doit être refusé.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('sort_order', $exception->errors());
        }

        $this->assertSame(0, $version->categoryAttributeTemplates()->count());
    }

    public function test_it_rejects_assignment_changes_in_a_published_version(): void
    {
        $version = $this->makePublishedVersion(withAssignment: true);
        $assignment = $version->categoryAttributeTemplates()->firstOrFail();

        try {
            app(SaveDraftCategoryAttributeAssignment::class)->update($assignment, [
                'is_required' => true,
            ]);
            $this->fail('Une association publiée ne doit pas être modifiable.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('business_domain_version_id', $exception->errors());
        }

        try {
            app(SaveDraftCategoryAttributeAssignment::class)->unassign($assignment);
            $this->fail('Une association publiée ne doit pas être supprimée.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('business_domain_version_id', $exception->errors());
        }

        $this->assertDatabaseHas('category_attribute_templates', ['id' => $assignment->id]);
    }

    private function makeDraftVersion(string $versionNumber = '1.0.0'): BusinessDomainVersion
    {
        $domain = BusinessDomain::query()->create([
            'code' => 'haircare',
            'name' => 'Haircare',
            'is_active' => true,
        ]);

        return $domain->versions()->create(['version' => $versionNumber]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeCategory(BusinessDomainVersion $version, array $overrides = []): CategoryTemplate
    {
        return $version->categoryTemplates()->create(array_replace([
            'code' => 'hair-products',
            'name' => 'Produits capillaires',
            'slug' => 'hair-products',
            'is_assignable' => true,
            'is_active' => true,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeAttribute(BusinessDomainVersion $version, array $overrides = []): AttributeTemplate
    {
        return $version->attributeTemplates()->create(array_replace([
            'code' => 'brand',
            'name' => 'Marque',
            'data_type' => AttributeTemplate::TYPE_TEXT,
            'is_active' => true,
        ], $overrides));
    }

    private function makeAssignment(
        BusinessDomainVersion $version,
        CategoryTemplate $category,
        AttributeTemplate $attribute,
    ): CategoryAttributeTemplate {
        return $version->categoryAttributeTemplates()->create([
            'category_template_id' => $category->id,
            'attribute_template_id' => $attribute->id,
            'value_scope' => CategoryAttributeTemplate::SCOPE_PRODUCT,
            'is_required' => false,
            'sort_order' => 0,
        ]);
    }

    private function makePublishedVersion(bool $withAssignment = false): BusinessDomainVersion
    {
        $version = $this->makeDraftVersion();
        $category = $this->makeCategory($version);
        $attribute = $this->makeAttribute($version);

        if ($withAssignment) {
            $this->makeAssignment($version, $category, $attribute);
        }

        return app(PublishBusinessDomainVersion::class)->handle($version, false);
    }
}
