<?php

namespace Tests\Feature;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use App\Models\CategoryTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManageBusinessDomainAttributesCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_lists_attributes_with_type_options_status_and_assignment_count(): void
    {
        $version = $this->makeDraftVersion();
        $attribute = $this->makeAttribute($version, [
            'code' => 'hair_type',
            'name' => 'Type de cheveux',
            'data_type' => AttributeTemplate::TYPE_SINGLE_SELECT,
            'options' => [
                ['value' => 'straight', 'label' => 'Lisse'],
                ['value' => 'curly', 'label' => 'Bouclé'],
            ],
        ]);
        $category = $this->makeCategory($version);
        CategoryAttributeTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'category_template_id' => $category->id,
            'attribute_template_id' => $attribute->id,
            'value_scope' => CategoryAttributeTemplate::SCOPE_VARIANT,
            'is_required' => true,
            'sort_order' => 1,
        ]);

        $this->artisan('myshop:domain:attributes', [
            'domain' => $version->domain->code,
            'version' => $version->version,
        ])
            ->expectsOutputToContain('Type de cheveux')
            ->expectsOutputToContain('hair_type')
            ->expectsOutputToContain('single_select')
            ->expectsOutputToContain('straight = Lisse')
            ->expectsOutputToContain('Perruques')
            ->expectsOutputToContain('1 active(s)')
            ->assertExitCode(0);
    }

    public function test_command_creates_a_text_attribute_in_a_draft_version(): void
    {
        $version = $this->makeDraftVersion();

        $this->artisan('myshop:domain:attribute:create', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'code' => 'hair_origin',
            'name' => 'Origine des cheveux',
            'type' => AttributeTemplate::TYPE_TEXT,
            '--description' => 'Pays ou région d’origine.',
            '--yes' => true,
        ])
            ->expectsOutputToContain('Caractéristique créée : Origine des cheveux')
            ->assertExitCode(0);

        $this->assertDatabaseHas('attribute_templates', [
            'business_domain_version_id' => $version->id,
            'code' => 'hair_origin',
            'name' => 'Origine des cheveux',
            'data_type' => AttributeTemplate::TYPE_TEXT,
            'is_active' => true,
        ]);
    }

    public function test_command_creates_a_measurement_attribute_with_unit(): void
    {
        $version = $this->makeDraftVersion();

        $this->artisan('myshop:domain:attribute:create', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'code' => 'hair_length',
            'name' => 'Longueur',
            'type' => AttributeTemplate::TYPE_MEASUREMENT,
            '--unit' => 'cm',
            '--yes' => true,
        ])
            ->expectsOutputToContain('Caractéristique créée : Longueur')
            ->assertExitCode(0);

        $this->assertDatabaseHas('attribute_templates', [
            'business_domain_version_id' => $version->id,
            'code' => 'hair_length',
            'data_type' => AttributeTemplate::TYPE_MEASUREMENT,
            'unit_code' => 'cm',
        ]);
    }

    public function test_command_creates_a_select_attribute_from_json_options(): void
    {
        $version = $this->makeDraftVersion();
        $options = json_encode([
            ['value' => 'straight', 'label' => 'Lisse'],
            ['value' => 'curly', 'label' => 'Bouclé'],
        ], JSON_THROW_ON_ERROR);

        $this->artisan('myshop:domain:attribute:create', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'code' => 'hair_texture',
            'name' => 'Texture',
            'type' => AttributeTemplate::TYPE_SINGLE_SELECT,
            '--options' => $options,
            '--yes' => true,
        ])
            ->expectsOutputToContain('Nombre d’options : 2')
            ->assertExitCode(0);

        $attribute = AttributeTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->where('code', 'hair_texture')
            ->firstOrFail();

        $this->assertSame('straight', $attribute->options[0]['value']);
        $this->assertSame('Bouclé', $attribute->options[1]['label']);
    }

    public function test_command_requires_a_unit_for_measurement_type(): void
    {
        $version = $this->makeDraftVersion();

        $this->artisan('myshop:domain:attribute:create', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'code' => 'weight',
            'name' => 'Poids',
            'type' => AttributeTemplate::TYPE_MEASUREMENT,
            '--yes' => true,
        ])
            ->expectsOutputToContain('exige une unité avec --unit')
            ->assertExitCode(1);

        $this->assertDatabaseMissing('attribute_templates', [
            'business_domain_version_id' => $version->id,
            'code' => 'weight',
        ]);
    }

    public function test_command_requires_options_for_choice_types(): void
    {
        $version = $this->makeDraftVersion();

        $this->artisan('myshop:domain:attribute:create', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'code' => 'hair_color',
            'name' => 'Couleur',
            'type' => AttributeTemplate::TYPE_SINGLE_SELECT,
            '--yes' => true,
        ])
            ->expectsOutputToContain('exigent des options JSON non vides')
            ->assertExitCode(1);
    }

    public function test_command_updates_attribute_details_and_type_configuration(): void
    {
        $version = $this->makeDraftVersion();
        $attribute = $this->makeAttribute($version, [
            'code' => 'hair_texture',
            'name' => 'Texture',
            'data_type' => AttributeTemplate::TYPE_SINGLE_SELECT,
            'options' => [
                ['value' => 'straight', 'label' => 'Lisse'],
                ['value' => 'curly', 'label' => 'Bouclé'],
            ],
        ]);
        $newOptions = json_encode([
            ['value' => 'wavy', 'label' => 'Ondulé'],
            ['value' => 'coily', 'label' => 'Crépu'],
        ], JSON_THROW_ON_ERROR);

        $this->artisan('myshop:domain:attribute:update', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'attribute' => $attribute->id,
            '--name' => 'Texture des cheveux',
            '--description' => 'Type de texture.',
            '--options' => $newOptions,
            '--yes' => true,
        ])
            ->expectsOutputToContain('Caractéristique mise à jour')
            ->assertExitCode(0);

        $updated = $attribute->fresh();
        $this->assertSame('Texture des cheveux', $updated->name);
        $this->assertSame('wavy', $updated->options[0]['value']);
    }

    public function test_command_can_change_choice_attribute_to_text_and_clear_options(): void
    {
        $version = $this->makeDraftVersion();
        $attribute = $this->makeAttribute($version, [
            'data_type' => AttributeTemplate::TYPE_SINGLE_SELECT,
            'options' => [['value' => 'natural', 'label' => 'Naturel']],
        ]);

        $this->artisan('myshop:domain:attribute:update', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'attribute' => $attribute->id,
            '--type' => AttributeTemplate::TYPE_TEXT,
            '--clear-options' => true,
            '--yes' => true,
        ])->assertExitCode(0);

        $this->assertSame(AttributeTemplate::TYPE_TEXT, $attribute->fresh()->data_type);
        $this->assertNull($attribute->fresh()->options);
    }

    public function test_command_deactivates_attribute_without_deleting_assignments(): void
    {
        $version = $this->makeDraftVersion();
        $attribute = $this->makeAttribute($version);
        $category = $this->makeCategory($version);
        CategoryAttributeTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'category_template_id' => $category->id,
            'attribute_template_id' => $attribute->id,
            'value_scope' => CategoryAttributeTemplate::SCOPE_PRODUCT,
            'is_required' => false,
            'sort_order' => 0,
        ]);

        $this->artisan('myshop:domain:attribute:deactivate', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'attribute' => $attribute->id,
            '--yes' => true,
        ])
            ->expectsOutputToContain('Caractéristique désactivée')
            ->assertExitCode(0);

        $this->assertFalse($attribute->fresh()->is_active);
        $this->assertDatabaseHas('category_attribute_templates', [
            'business_domain_version_id' => $version->id,
            'category_template_id' => $category->id,
            'attribute_template_id' => $attribute->id,
        ]);
    }

    public function test_commands_refuse_to_modify_a_published_version(): void
    {
        $version = $this->makeDraftVersion();
        $version->forceFill([
            'status' => BusinessDomainVersion::STATUS_PUBLISHED,
            'published_at' => now(),
        ])->saveQuietly();

        $this->artisan('myshop:domain:attribute:create', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'code' => 'new-attribute',
            'name' => 'Nouvelle caractéristique',
            'type' => AttributeTemplate::TYPE_TEXT,
            '--yes' => true,
        ])
            ->expectsOutputToContain('ne peuvent être modifiées que dans une version en brouillon')
            ->assertExitCode(1);

        $this->assertDatabaseMissing('attribute_templates', [
            'business_domain_version_id' => $version->id,
            'code' => 'new-attribute',
        ]);
    }

    public function test_command_refuses_attribute_from_another_version(): void
    {
        $version = $this->makeDraftVersion('1.1.0');
        $otherVersion = $this->makeDraftVersion('1.2.0', $version->domain);
        $attribute = $this->makeAttribute($otherVersion);

        $this->artisan('myshop:domain:attribute:update', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'attribute' => $attribute->id,
            '--name' => 'Nom invalide',
            '--yes' => true,
        ])
            ->expectsOutputToContain('n’appartient pas à la version indiquée')
            ->assertExitCode(1);

        $this->assertSame('Caractéristique test', $attribute->fresh()->name);
    }

    private function makeDraftVersion(
        string $versionNumber = '1.1.0',
        ?BusinessDomain $domain = null,
    ): BusinessDomainVersion {
        static $sequence = 0;
        $sequence++;

        $domain ??= BusinessDomain::query()->create([
            'code' => 'attribute-cli-'.$sequence,
            'name' => 'Domaine test caractéristiques '.$sequence,
            'is_active' => true,
        ]);

        return $domain->versions()->create([
            'version' => $versionNumber,
            'status' => BusinessDomainVersion::STATUS_DRAFT,
            'is_default_for_new_stores' => false,
        ]);
    }

    /** @param array<string, mixed> $overrides */
    private function makeAttribute(BusinessDomainVersion $version, array $overrides = []): AttributeTemplate
    {
        static $sequence = 0;
        $sequence++;

        return AttributeTemplate::query()->create(array_replace([
            'business_domain_version_id' => $version->id,
            'code' => 'attribute-'.$sequence,
            'name' => 'Caractéristique test',
            'description' => null,
            'data_type' => AttributeTemplate::TYPE_TEXT,
            'unit_code' => null,
            'options' => null,
            'is_active' => true,
        ], $overrides));
    }

    /** @param array<string, mixed> $overrides */
    private function makeCategory(BusinessDomainVersion $version, array $overrides = []): CategoryTemplate
    {
        static $sequence = 0;
        $sequence++;

        return CategoryTemplate::query()->create(array_replace([
            'business_domain_version_id' => $version->id,
            'parent_id' => null,
            'code' => 'category-'.$sequence,
            'name' => 'Perruques',
            'slug' => 'perruques-'.$sequence,
            'description' => null,
            'sort_order' => 1,
            'is_assignable' => true,
            'is_active' => true,
        ], $overrides));
    }
}
