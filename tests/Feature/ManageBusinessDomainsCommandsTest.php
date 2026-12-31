<?php

namespace Tests\Feature;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Services\BusinessDomains\PublishBusinessDomainVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManageBusinessDomainsCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_a_domain_with_its_initial_draft_version(): void
    {
        $this->artisan('myshop:domain:create', [
            'code' => 'electronics',
            'name' => 'Électronique et accessoires',
            '--initial-version' => '1.0.0',
            '--description' => 'Téléphones, accessoires et équipements électroniques.',
            '--notes' => 'Configuration initiale.',
            '--yes' => true,
        ])
            ->expectsOutputToContain('Domaine créé')
            ->expectsOutputToContain('Première version : 1.0.0')
            ->assertExitCode(0);

        $domain = BusinessDomain::query()->where('code', 'electronics')->firstOrFail();

        $this->assertTrue($domain->is_active);
        $this->assertSame('Électronique et accessoires', $domain->name);
        $this->assertDatabaseHas('business_domain_versions', [
            'business_domain_id' => $domain->id,
            'version' => '1.0.0',
            'status' => BusinessDomainVersion::STATUS_DRAFT,
            'is_default_for_new_stores' => false,
        ]);
    }

    public function test_create_command_rejects_invalid_or_duplicate_domain_codes(): void
    {
        $this->artisan('myshop:domain:create', [
            'code' => 'Hair Care',
            'name' => 'Hair Care',
            '--yes' => true,
        ])->assertExitCode(1);

        BusinessDomain::query()->create([
            'code' => 'haircare',
            'name' => 'Haircare',
            'is_active' => true,
        ]);

        $this->artisan('myshop:domain:create', [
            'code' => 'haircare',
            'name' => 'Autre domaine',
            '--yes' => true,
        ])->assertExitCode(1);

        $this->assertDatabaseCount('business_domains', 1);
    }

    public function test_command_lists_domain_status_version_counts_and_default(): void
    {
        [$domain, $published] = $this->makePublishedDefaultDomain('haircare');
        $domain->versions()->create([
            'version' => '1.1.0',
            'status' => BusinessDomainVersion::STATUS_DRAFT,
            'is_default_for_new_stores' => false,
        ]);

        $this->artisan('myshop:domains')
            ->expectsOutputToContain('haircare')
            ->expectsOutputToContain('1.0.0')
            ->expectsOutputToContain('Disponible')
            ->expectsOutputToContain('Brouillons')
            ->assertExitCode(0);

        $this->assertTrue($published->fresh()->is_default_for_new_stores);
    }

    public function test_inspect_command_shows_domain_metadata_and_version_inventory(): void
    {
        [$domain] = $this->makePublishedDefaultDomain('beauty');

        $this->artisan('myshop:domain:inspect', [
            'domain' => $domain->code,
        ])
            ->expectsOutputToContain('DOMAINE')
            ->expectsOutputToContain('beauty')
            ->expectsOutputToContain('Version par défaut')
            ->expectsOutputToContain('VERSIONS')
            ->expectsOutputToContain('1.0.0')
            ->expectsOutputToContain('Publiée')
            ->assertExitCode(0);
    }

    public function test_update_command_changes_name_and_description_but_keeps_technical_code(): void
    {
        $domain = BusinessDomain::query()->create([
            'code' => 'haircare',
            'name' => 'Ancien nom',
            'description' => 'Ancienne description',
            'is_active' => true,
        ]);

        $this->artisan('myshop:domain:update', [
            'domain' => 'haircare',
            '--name' => 'Nouveau nom',
            '--description' => 'Nouvelle description',
            '--yes' => true,
        ])
            ->expectsOutputToContain('Domaine mis à jour')
            ->assertExitCode(0);

        $updated = $domain->fresh();
        $this->assertSame('haircare', $updated->code);
        $this->assertSame('Nouveau nom', $updated->name);
        $this->assertSame('Nouvelle description', $updated->description);
    }

    public function test_update_command_can_clear_description_and_rejects_empty_changes(): void
    {
        $domain = BusinessDomain::query()->create([
            'code' => 'haircare',
            'name' => 'Haircare',
            'description' => 'À effacer',
            'is_active' => true,
        ]);

        $this->artisan('myshop:domain:update', [
            'domain' => 'haircare',
            '--clear-description' => true,
            '--yes' => true,
        ])->assertExitCode(0);

        $this->assertNull($domain->fresh()->description);

        $this->artisan('myshop:domain:update', [
            'domain' => 'haircare',
            '--yes' => true,
        ])->expectsOutputToContain('Aucune modification fournie')
          ->assertExitCode(1);
    }

    public function test_deactivate_and_activate_preserve_the_published_default_version(): void
    {
        [$domain, $version] = $this->makePublishedDefaultDomain('haircare');

        $this->artisan('myshop:domain:deactivate', [
            'domain' => $domain->code,
            '--yes' => true,
        ])
            ->expectsOutputToContain('Domaine désactivé')
            ->assertExitCode(0);

        $this->assertFalse($domain->fresh()->is_active);
        $this->assertSame(BusinessDomainVersion::STATUS_PUBLISHED, $version->fresh()->status);
        $this->assertTrue($version->fresh()->is_default_for_new_stores);

        $this->artisan('myshop:domain:activate', [
            'domain' => $domain->code,
            '--yes' => true,
        ])
            ->expectsOutputToContain('Domaine activé')
            ->expectsOutputToContain('Version par défaut : 1.0.0')
            ->assertExitCode(0);

        $this->assertTrue($domain->fresh()->is_active);
        $this->assertTrue($version->fresh()->is_default_for_new_stores);
    }

    public function test_activation_without_a_default_version_warns_that_provisioning_is_unavailable(): void
    {
        $domain = BusinessDomain::query()->create([
            'code' => 'draft-domain',
            'name' => 'Domaine en préparation',
            'is_active' => false,
        ]);
        $domain->versions()->create([
            'version' => '1.0.0',
            'status' => BusinessDomainVersion::STATUS_DRAFT,
            'is_default_for_new_stores' => false,
        ]);

        $this->artisan('myshop:domain:activate', [
            'domain' => $domain->code,
            '--yes' => true,
        ])
            ->expectsOutputToContain('Domaine activé')
            ->expectsOutputToContain('Aucune version par défaut')
            ->assertExitCode(0);

        $this->assertTrue($domain->fresh()->is_active);
    }

    public function test_commands_fail_for_unknown_domain_codes(): void
    {
        $this->artisan('myshop:domain:inspect', ['domain' => 'missing'])
            ->assertExitCode(1);

        $this->artisan('myshop:domain:activate', ['domain' => 'missing', '--yes' => true])
            ->assertExitCode(1);

        $this->artisan('myshop:domain:deactivate', ['domain' => 'missing', '--yes' => true])
            ->assertExitCode(1);
    }

    /** @return array{BusinessDomain, BusinessDomainVersion} */
    private function makePublishedDefaultDomain(string $code): array
    {
        $domain = BusinessDomain::query()->create([
            'code' => $code,
            'name' => ucfirst($code),
            'description' => 'Domaine de test.',
            'is_active' => true,
        ]);

        $version = $domain->versions()->create([
            'version' => '1.0.0',
            'status' => BusinessDomainVersion::STATUS_DRAFT,
            'is_default_for_new_stores' => false,
        ]);

        $version->categoryTemplates()->create([
            'code' => 'products',
            'name' => 'Produits',
            'slug' => 'products-'.$code,
            'sort_order' => 1,
            'is_assignable' => true,
            'is_active' => true,
        ]);

        $published = app(PublishBusinessDomainVersion::class)->handle($version, true);

        return [$domain->fresh(), $published];
    }
}
