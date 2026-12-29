<?php

namespace Tests\Feature;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManageBusinessDomainCategoriesCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_a_selectable_category_in_a_draft_version(): void
    {
        $version = $this->makeDraftVersion();

        $this->artisan('myshop:domain:category:create', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'code' => 'wigs',
            'name' => 'Perruques',
            'slug' => 'perruques',
            '--sort' => 4,
            '--assignable' => true,
            '--yes' => true,
        ])
            ->expectsOutputToContain('Catégorie créée : Perruques')
            ->assertExitCode(0);

        $this->assertDatabaseHas('category_templates', [
            'business_domain_version_id' => $version->id,
            'code' => 'wigs',
            'name' => 'Perruques',
            'slug' => 'perruques',
            'sort_order' => 4,
            'is_assignable' => true,
            'is_active' => true,
        ]);
    }

    public function test_command_creates_a_child_category_as_assignable(): void
    {
        $version = $this->makeDraftVersion();
        $parent = $this->makeCategory($version, [
            'code' => 'wigs-family',
            'name' => 'Perruques',
            'slug' => 'perruques-famille',
            'is_assignable' => false,
        ]);

        $this->artisan('myshop:domain:category:create', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'code' => 'synthetic-wigs',
            'name' => 'Perruques synthétiques',
            'slug' => 'perruques-synthetiques',
            '--parent' => $parent->id,
            '--yes' => true,
        ])
            ->expectsOutputToContain('Catégorie créée : Perruques synthétiques')
            ->assertExitCode(0);

        $this->assertDatabaseHas('category_templates', [
            'business_domain_version_id' => $version->id,
            'parent_id' => $parent->id,
            'code' => 'synthetic-wigs',
            'is_assignable' => true,
        ]);
    }

    public function test_command_updates_category_fields(): void
    {
        $version = $this->makeDraftVersion();
        $category = $this->makeCategory($version);

        $this->artisan('myshop:domain:category:update', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'category' => $category->id,
            '--name' => 'Perruques naturelles',
            '--slug' => 'perruques-naturelles',
            '--sort' => 8,
            '--inactive' => true,
            '--yes' => true,
        ])
            ->expectsOutputToContain('Catégorie mise à jour')
            ->assertExitCode(0);

        $this->assertDatabaseHas('category_templates', [
            'id' => $category->id,
            'name' => 'Perruques naturelles',
            'slug' => 'perruques-naturelles',
            'sort_order' => 8,
            'is_active' => false,
        ]);
    }

    public function test_command_can_clear_a_category_description(): void
    {
        $version = $this->makeDraftVersion();
        $category = $this->makeCategory($version, ['description' => 'Ancienne description']);

        $this->artisan('myshop:domain:category:update', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'category' => $category->id,
            '--clear-description' => true,
            '--yes' => true,
        ])->assertExitCode(0);

        $this->assertDatabaseHas('category_templates', [
            'id' => $category->id,
            'description' => null,
        ]);
    }

    public function test_command_deactivates_category_without_deleting_it(): void
    {
        $version = $this->makeDraftVersion();
        $category = $this->makeCategory($version);

        $this->artisan('myshop:domain:category:deactivate', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'category' => $category->id,
            '--yes' => true,
        ])
            ->expectsOutputToContain('Catégorie désactivée')
            ->assertExitCode(0);

        $this->assertDatabaseHas('category_templates', [
            'id' => $category->id,
            'is_active' => false,
        ]);
    }

    public function test_commands_refuse_to_modify_a_published_version(): void
    {
        $version = $this->makeDraftVersion();
        $version->forceFill([
            'status' => BusinessDomainVersion::STATUS_PUBLISHED,
            'published_at' => now(),
        ])->saveQuietly();

        $this->artisan('myshop:domain:category:create', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'code' => 'new-category',
            'name' => 'Nouvelle catégorie',
            'slug' => 'nouvelle-categorie',
            '--assignable' => true,
            '--yes' => true,
        ])
            ->expectsOutputToContain('ne peuvent être modifiées que dans une version en brouillon')
            ->assertExitCode(1);

        $this->assertDatabaseMissing('category_templates', [
            'business_domain_version_id' => $version->id,
            'code' => 'new-category',
        ]);
    }

    public function test_update_refuses_a_category_from_another_version(): void
    {
        $version = $this->makeDraftVersion('1.1.0');
        $otherVersion = $this->makeDraftVersion('1.2.0', $version->domain);
        $category = $this->makeCategory($otherVersion);

        $this->artisan('myshop:domain:category:update', [
            'domain' => $version->domain->code,
            'version' => $version->version,
            'category' => $category->id,
            '--name' => 'Nom invalide',
            '--yes' => true,
        ])
            ->expectsOutputToContain('n’appartient pas à la version indiquée')
            ->assertExitCode(1);

        $this->assertSame('Perruques', $category->fresh()->name);
    }

    private function makeDraftVersion(
        string $versionNumber = '1.1.0',
        ?BusinessDomain $domain = null,
    ): BusinessDomainVersion {
        static $sequence = 0;
        $sequence++;

        $domain ??= BusinessDomain::query()->create([
            'code' => 'category-cli-'.$sequence,
            'name' => 'Domaine test catégories '.$sequence,
            'is_active' => true,
        ]);

        return $domain->versions()->create([
            'version' => $versionNumber,
            'status' => BusinessDomainVersion::STATUS_DRAFT,
            'is_default_for_new_stores' => false,
        ]);
    }

    /** @param array<string, mixed> $overrides */
    private function makeCategory(BusinessDomainVersion $version, array $overrides = []): CategoryTemplate
    {
        static $sequence = 0;
        $sequence++;

        return CategoryTemplate::query()->create(array_replace([
            'business_domain_version_id' => $version->id,
            'parent_id' => null,
            'code' => 'wigs-'.$sequence,
            'name' => 'Perruques',
            'slug' => 'perruques-'.$sequence,
            'description' => null,
            'sort_order' => 1,
            'is_assignable' => true,
            'is_active' => true,
        ], $overrides));
    }
}
