<?php

namespace Tests\Feature;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use App\Models\CategoryTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InspectBusinessDomainVersionCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_displays_version_categories_attributes_and_assignments(): void
    {
        $domain = BusinessDomain::query()->create([
            'code' => 'haircare-inspect',
            'name' => 'Mèches et produits capillaires',
            'is_active' => true,
        ]);
        $version = $domain->versions()->create([
            'version' => '1.1.0',
            'status' => BusinessDomainVersion::STATUS_DRAFT,
            'is_default_for_new_stores' => false,
        ]);

        $category = CategoryTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'parent_id' => null,
            'code' => 'wigs',
            'name' => 'Perruques',
            'slug' => 'perruques',
            'sort_order' => 1,
            'is_assignable' => true,
            'is_active' => true,
        ]);

        $attribute = AttributeTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'code' => 'hair_type',
            'name' => 'Type de cheveux',
            'description' => 'Type de cheveux de la perruque.',
            'data_type' => AttributeTemplate::TYPE_SINGLE_SELECT,
            'options' => [
                ['value' => 'straight', 'label' => 'Lisse'],
                ['value' => 'curly', 'label' => 'Bouclé'],
            ],
            'is_active' => true,
        ]);

        CategoryAttributeTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'category_template_id' => $category->id,
            'attribute_template_id' => $attribute->id,
            'value_scope' => CategoryAttributeTemplate::SCOPE_VARIANT,
            'is_required' => true,
            'sort_order' => 2,
        ]);

        $this->artisan('myshop:domain:version:inspect', [
            'domain' => $domain->code,
            'version' => $version->version,
        ])
            ->expectsOutputToContain('Mèches et produits capillaires')
            ->expectsOutputToContain('Brouillon')
            ->expectsOutputToContain('Perruques')
            ->expectsOutputToContain('hair_type')
            ->expectsOutputToContain('Lisse')
            ->expectsOutputToContain('Variante')
            ->expectsOutputToContain('Résumé : 1 catégorie(s), 1 caractéristique(s), 1 association(s).')
            ->assertExitCode(0);
    }

    public function test_command_reports_unknown_domain(): void
    {
        $this->artisan('myshop:domain:version:inspect', [
            'domain' => 'missing-domain',
            'version' => '1.0.0',
        ])
            ->expectsOutputToContain('Aucun domaine ne possède')
            ->assertExitCode(1);
    }

    public function test_command_reports_unknown_version_for_existing_domain(): void
    {
        $domain = BusinessDomain::query()->create([
            'code' => 'existing-domain',
            'name' => 'Domaine existant',
            'is_active' => true,
        ]);

        $this->artisan('myshop:domain:version:inspect', [
            'domain' => $domain->code,
            'version' => '9.9.9',
        ])
            ->expectsOutputToContain('n’existe pas dans le domaine')
            ->assertExitCode(1);
    }

    public function test_command_displays_empty_sections_for_an_empty_draft(): void
    {
        $domain = BusinessDomain::query()->create([
            'code' => 'empty-domain',
            'name' => 'Domaine vide',
            'is_active' => true,
        ]);
        $domain->versions()->create(['version' => '0.1.0']);

        $this->artisan('myshop:domain:version:inspect', [
            'domain' => 'empty-domain',
            'version' => '0.1.0',
        ])
            ->expectsOutputToContain('Aucune catégorie')
            ->expectsOutputToContain('Aucune caractéristique')
            ->expectsOutputToContain('Aucune association')
            ->assertExitCode(0);
    }
}
