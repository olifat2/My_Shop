<?php

namespace Tests\Feature;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryTemplate;
use App\Services\BusinessDomains\PublishBusinessDomainVersion;
use App\Services\BusinessDomains\SaveDraftAttributeTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SaveDraftAttributeTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_text_attribute_in_a_draft_version(): void
    {
        $version = $this->makeDraftVersion();

        $attribute = app(SaveDraftAttributeTemplate::class)->create($version, [
            'code' => 'brand',
            'name' => 'Marque',
            'description' => 'Marque du produit.',
            'data_type' => AttributeTemplate::TYPE_TEXT,
        ]);

        $this->assertModelExists($attribute);
        $this->assertSame($version->id, $attribute->business_domain_version_id);
        $this->assertSame('brand', $attribute->code);
        $this->assertSame(AttributeTemplate::TYPE_TEXT, $attribute->data_type);
        $this->assertNull($attribute->unit_code);
        $this->assertNull($attribute->options);
        $this->assertTrue($attribute->is_active);
    }

    public function test_it_creates_a_measurement_attribute_with_a_unit(): void
    {
        $version = $this->makeDraftVersion();

        $attribute = app(SaveDraftAttributeTemplate::class)->create($version, [
            'code' => 'volume',
            'name' => 'Volume',
            'data_type' => AttributeTemplate::TYPE_MEASUREMENT,
            'unit_code' => 'ml',
        ]);

        $this->assertSame(AttributeTemplate::TYPE_MEASUREMENT, $attribute->data_type);
        $this->assertSame('ml', $attribute->unit_code);
    }

    public function test_it_creates_a_choice_attribute_with_options(): void
    {
        $version = $this->makeDraftVersion();
        $options = [
            ['value' => 'small', 'label' => 'Petit'],
            ['value' => 'large', 'label' => 'Grand'],
        ];

        $attribute = app(SaveDraftAttributeTemplate::class)->create($version, [
            'code' => 'size',
            'name' => 'Taille',
            'data_type' => AttributeTemplate::TYPE_SINGLE_SELECT,
            'options' => $options,
        ]);

        $this->assertSame(
            ['small', 'large'],
            array_column($attribute->options, 'value')
        );

        $this->assertSame(
            ['Petit', 'Grand'],
            array_column($attribute->options, 'label')
        );
    }

    public function test_it_updates_attribute_details_and_type_configuration(): void
    {
        $version = $this->makeDraftVersion();
        $attribute = $this->makeAttribute($version, [
            'code' => 'volume',
            'name' => 'Volume',
            'data_type' => AttributeTemplate::TYPE_MEASUREMENT,
            'unit_code' => 'ml',
        ]);

        $updated = app(SaveDraftAttributeTemplate::class)->update($attribute, [
            'name' => 'Contenance',
            'data_type' => AttributeTemplate::TYPE_TEXT,
            'unit_code' => null,
        ]);

        $this->assertSame('Contenance', $updated->name);
        $this->assertSame(AttributeTemplate::TYPE_TEXT, $updated->data_type);
        $this->assertNull($updated->unit_code);
        $this->assertNull($updated->options);
    }

    public function test_it_deactivates_an_attribute_without_deleting_it(): void
    {
        $version = $this->makeDraftVersion();
        $attribute = $this->makeAttribute($version);

        $deactivated = app(SaveDraftAttributeTemplate::class)->deactivate($attribute);

        $this->assertFalse($deactivated->is_active);
        $this->assertDatabaseHas('attribute_templates', [
            'id' => $attribute->id,
            'business_domain_version_id' => $version->id,
            'is_active' => false,
        ]);
    }

    public function test_it_rejects_a_duplicate_attribute_code_inside_the_same_version(): void
    {
        $version = $this->makeDraftVersion();
        $this->makeAttribute($version);

        try {
            app(SaveDraftAttributeTemplate::class)->create($version, [
                'code' => 'brand',
                'name' => 'Autre marque',
                'data_type' => AttributeTemplate::TYPE_TEXT,
            ]);
            $this->fail('Un code déjà utilisé dans la version doit être refusé.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('code', $exception->errors());
        }

        $this->assertSame(1, $version->attributeTemplates()->count());
    }

    public function test_it_rejects_invalid_choice_options(): void
    {
        $version = $this->makeDraftVersion();

        try {
            app(SaveDraftAttributeTemplate::class)->create($version, [
                'code' => 'size',
                'name' => 'Taille',
                'data_type' => AttributeTemplate::TYPE_SINGLE_SELECT,
                'options' => [['value' => '', 'label' => 'Petit']],
            ]);
            $this->fail('Une option sans code valide doit être refusée.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('options', $exception->errors());
        }

        $this->assertSame(0, $version->attributeTemplates()->count());
    }

    public function test_it_rejects_a_measurement_without_a_unit(): void
    {
        $version = $this->makeDraftVersion();

        try {
            app(SaveDraftAttributeTemplate::class)->create($version, [
                'code' => 'weight',
                'name' => 'Poids',
                'data_type' => AttributeTemplate::TYPE_MEASUREMENT,
            ]);
            $this->fail('Une mesure sans unité doit être refusée.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('unit_code', $exception->errors());
        }

        $this->assertSame(0, $version->attributeTemplates()->count());
    }

    public function test_it_rejects_attribute_creation_in_a_published_version(): void
    {
        $version = $this->makePublishedVersion();

        try {
            app(SaveDraftAttributeTemplate::class)->create($version, [
                'code' => 'new-attribute',
                'name' => 'Nouvel attribut',
                'data_type' => AttributeTemplate::TYPE_TEXT,
            ]);
            $this->fail('Une version publiée ne doit pas recevoir de caractéristique.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('business_domain_version_id', $exception->errors());
        }

        $this->assertDatabaseMissing('attribute_templates', [
            'business_domain_version_id' => $version->id,
            'code' => 'new-attribute',
        ]);
    }

    public function test_it_rejects_attribute_updates_in_a_published_version(): void
    {
        $version = $this->makePublishedVersion();
        $attribute = $version->attributeTemplates()->firstOrFail();

        try {
            app(SaveDraftAttributeTemplate::class)->update($attribute, [
                'name' => 'Nom modifié',
            ]);
            $this->fail('Une caractéristique publiée ne doit pas être modifiable.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('business_domain_version_id', $exception->errors());
        }

        $this->assertSame('Marque', $attribute->fresh()->name);
    }

    private function makeDraftVersion(): BusinessDomainVersion
    {
        $domain = BusinessDomain::query()->create([
            'code' => 'haircare',
            'name' => 'Haircare',
            'is_active' => true,
        ]);

        return $domain->versions()->create(['version' => '1.0.0']);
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
        ], $overrides));
    }

    private function makePublishedVersion(): BusinessDomainVersion
    {
        $version = $this->makeDraftVersion();

        CategoryTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'code' => 'products',
            'name' => 'Produits',
            'slug' => 'products',
            'is_assignable' => true,
        ]);
        $this->makeAttribute($version);

        return app(PublishBusinessDomainVersion::class)->handle($version, false);
    }
}
