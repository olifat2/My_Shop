<?php

namespace Tests\Feature;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use App\Models\CategoryTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListBusinessDomainCategoriesCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_lists_categories_and_their_assigned_attributes(): void
    {
        $domain = $this->makeDomain('haircare');
        $version = $domain->versions()->create(['version' => '1.1.0']);

        $family = CategoryTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'code' => 'wigs-family',
            'name' => 'Perruques',
            'slug' => 'perruques',
            'is_assignable' => false,
            'is_active' => true,
        ]);

        $category = CategoryTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'parent_id' => $family->id,
            'code' => 'lace-wigs',
            'name' => 'Perruques Lace',
            'slug' => 'perruques-lace',
            'sort_order' => 2,
            'is_assignable' => true,
            'is_active' => true,
        ]);

        $attribute = AttributeTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'code' => 'hair-length',
            'name' => 'Longueur',
            'data_type' => AttributeTemplate::TYPE_INTEGER,
            'is_active' => true,
        ]);

        CategoryAttributeTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'category_template_id' => $category->id,
            'attribute_template_id' => $attribute->id,
            'value_scope' => CategoryAttributeTemplate::SCOPE_VARIANT,
            'is_required' => true,
            'sort_order' => 1,
        ]);

        $unassigned = AttributeTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'code' => 'hair-origin',
            'name' => 'Origine des cheveux',
            'data_type' => AttributeTemplate::TYPE_TEXT,
            'is_active' => true,
        ]);

        $this->artisan('myshop:domain:categories', [
            'domain' => $domain->code,
            'version' => $version->version,
        ])
            ->expectsOutputToContain('Perruques Lace')
            ->expectsOutputToContain('Perruques (#'.$family->id.')')
            ->expectsOutputToContain('Longueur')
            ->expectsOutputToContain('Variante')
            ->expectsOutputToContain('CARACTÉRISTIQUES NON ASSOCIÉES (1)')
            ->expectsOutputToContain('hair-origin')
            ->expectsOutputToContain('Résumé : 2 catégorie(s), 1 association(s), 1 caractéristique(s) non associée(s).')
            ->assertExitCode(0);

        $this->assertDatabaseHas('category_templates', ['id' => $family->id]);
        $this->assertDatabaseHas('attribute_templates', ['id' => $unassigned->id]);
    }

    public function test_command_reports_an_unknown_domain(): void
    {
        $this->artisan('myshop:domain:categories', [
            'domain' => 'unknown-domain',
            'version' => '1.0.0',
        ])
            ->expectsOutputToContain('Aucun domaine ne possède')
            ->assertExitCode(1);
    }

    public function test_command_reports_an_unknown_version(): void
    {
        $domain = $this->makeDomain('haircare');

        $this->artisan('myshop:domain:categories', [
            'domain' => $domain->code,
            'version' => '9.9.9',
        ])
            ->expectsOutputToContain('n’existe pas dans le domaine')
            ->assertExitCode(1);
    }

    public function test_command_displays_empty_category_and_attribute_sections(): void
    {
        $domain = $this->makeDomain('empty-domain');
        $domain->versions()->create(['version' => '0.1.0']);

        $this->artisan('myshop:domain:categories', [
            'domain' => 'empty-domain',
            'version' => '0.1.0',
        ])
            ->expectsOutputToContain('Aucune catégorie')
            ->expectsOutputToContain('Aucune caractéristique n’est associée')
            ->expectsOutputToContain('Toutes les caractéristiques sont associées')
            ->assertExitCode(0);
    }

    private function makeDomain(string $code): BusinessDomain
    {
        return BusinessDomain::query()->create([
            'code' => $code,
            'name' => ucfirst($code),
            'is_active' => true,
        ]);
    }
}
