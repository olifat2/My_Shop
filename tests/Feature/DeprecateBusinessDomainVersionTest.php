<?php

namespace Tests\Feature;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\User;
use App\Services\BusinessDomains\DeprecateBusinessDomainVersion;
use App\Services\BusinessDomains\PublishBusinessDomainVersion;
use App\Services\Stores\CreateStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DeprecateBusinessDomainVersionTest extends TestCase
{
    use RefreshDatabase;

    public function test_deprecates_a_published_non_default_version_and_keeps_existing_stores_attached(): void
    {
        $domain = $this->makeDomain();
        $oldVersion = $this->makePublishedVersion($domain, '1.0.0', false);

        $manager = User::factory()->create();
        $store = app(CreateStore::class)->handle($manager, [
            'business_domain_version_id' => $oldVersion->id,
            'name' => 'Boutique historique',
            'slug' => 'boutique-historique',
        ]);

        $replacement = $this->makePublishedVersion($domain, '1.1.0', true);

        $deprecated = app(DeprecateBusinessDomainVersion::class)->handle(
            $oldVersion,
            'Remplacée par la version 1.1.0.',
        );

        $this->assertSame(BusinessDomainVersion::STATUS_DEPRECATED, $deprecated->status);
        $this->assertSame('Remplacée par la version 1.1.0.', $deprecated->deprecation_reason);
        $this->assertNotNull($deprecated->deprecated_at);
        $this->assertFalse($deprecated->is_default_for_new_stores);
        $this->assertSame(1, $deprecated->stores_count);
        $this->assertSame($oldVersion->id, $store->fresh()->business_domain_version_id);
        $this->assertTrue($replacement->fresh()->is_default_for_new_stores);
    }

    public function test_active_domain_cannot_deprecate_its_current_default_version(): void
    {
        $domain = $this->makeDomain();
        $default = $this->makePublishedVersion($domain, '1.0.0', true);
        $this->makePublishedVersion($domain, '1.1.0', false);

        try {
            app(DeprecateBusinessDomainVersion::class)->handle($default, 'Remplacement demandé.');
            $this->fail('La version par défaut ne doit pas être dépréciée avant le changement de défaut.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('is_default_for_new_stores', $exception->errors());
            $this->assertSame(BusinessDomainVersion::STATUS_PUBLISHED, $default->fresh()->status);
            $this->assertTrue($default->fresh()->is_default_for_new_stores);
        }
    }

    public function test_active_domain_cannot_deprecate_its_last_published_version(): void
    {
        $domain = $this->makeDomain();
        $onlyPublished = $this->makePublishedVersion($domain, '1.0.0', false);

        try {
            app(DeprecateBusinessDomainVersion::class)->handle($onlyPublished, 'Fin de support.');
            $this->fail('La dernière version publiée d’un domaine actif doit être conservée.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('version', $exception->errors());
            $this->assertSame(BusinessDomainVersion::STATUS_PUBLISHED, $onlyPublished->fresh()->status);
        }
    }

    public function test_inactive_domain_can_deprecate_its_default_version(): void
    {
        $domain = $this->makeDomain();
        $default = $this->makePublishedVersion($domain, '1.0.0', true);
        $domain->is_active = false;
        $domain->save();

        $deprecated = app(DeprecateBusinessDomainVersion::class)->handle(
            $default,
            'Domaine retiré de la plateforme.',
        );

        $this->assertSame(BusinessDomainVersion::STATUS_DEPRECATED, $deprecated->status);
        $this->assertFalse($deprecated->is_default_for_new_stores);
    }

    public function test_draft_version_cannot_be_deprecated(): void
    {
        $domain = $this->makeDomain();
        $draft = $domain->versions()->create(['version' => '1.0.0']);

        $this->expectException(ValidationException::class);
        app(DeprecateBusinessDomainVersion::class)->handle($draft, 'Motif quelconque.');
    }

    public function test_deprecation_reason_is_mandatory(): void
    {
        $domain = $this->makeDomain();
        $version = $this->makePublishedVersion($domain, '1.0.0', false);
        $this->makePublishedVersion($domain, '1.1.0', true);

        $this->expectException(ValidationException::class);
        app(DeprecateBusinessDomainVersion::class)->handle($version, '   ');
    }

    public function test_deprecated_version_metadata_cannot_be_changed_or_reactivated(): void
    {
        $domain = $this->makeDomain();
        $version = $this->makePublishedVersion($domain, '1.0.0', false);
        $this->makePublishedVersion($domain, '1.1.0', true);

        $deprecated = app(DeprecateBusinessDomainVersion::class)->handle($version, 'Remplacée.');
        $deprecated->deprecation_reason = 'Motif modifié.';

        $this->expectException(ValidationException::class);
        $deprecated->save();
    }

    public function test_model_blocks_direct_deprecation_outside_the_dedicated_service(): void
    {
        $domain = $this->makeDomain();
        $version = $this->makePublishedVersion($domain, '1.0.0', false);
        $this->makePublishedVersion($domain, '1.1.0', true);

        $version->status = BusinessDomainVersion::STATUS_DEPRECATED;
        $version->deprecation_reason = 'Tentative directe.';
        $version->deprecated_at = now();

        $this->expectException(ValidationException::class);
        $version->save();
    }

    public function test_command_deprecates_a_version_and_records_the_reason(): void
    {
        $domain = $this->makeDomain();
        $version = $this->makePublishedVersion($domain, '1.0.0', false);
        $this->makePublishedVersion($domain, '1.1.0', true);

        $this->artisan('myshop:domain:deprecate', [
            'domain' => $domain->code,
            'version' => $version->version,
            '--reason' => 'Remplacée par 1.1.0.',
            '--yes' => true,
        ])
            ->expectsOutputToContain('est maintenant dépréciée')
            ->expectsOutputToContain('Remplacée par 1.1.0.')
            ->assertExitCode(0);

        $this->assertSame(BusinessDomainVersion::STATUS_DEPRECATED, $version->fresh()->status);
    }

    public function test_command_refuses_to_run_without_a_reason_in_non_interactive_mode(): void
    {
        $domain = $this->makeDomain();
        $version = $this->makePublishedVersion($domain, '1.0.0', false);
        $this->makePublishedVersion($domain, '1.1.0', true);

        $this->artisan('myshop:domain:deprecate', [
            'domain' => $domain->code,
            'version' => $version->version,
            '--yes' => true,
            '--no-interaction' => true,
        ])
            ->expectsOutputToContain('Le motif est obligatoire')
            ->assertExitCode(1);

        $this->assertSame(BusinessDomainVersion::STATUS_PUBLISHED, $version->fresh()->status);
    }

    private function makeDomain(): BusinessDomain
    {
        return BusinessDomain::query()->create([
            'code' => 'deprecation-domain-'.strtolower(bin2hex(random_bytes(3))),
            'name' => 'Domaine de dépréciation',
            'is_active' => true,
        ]);
    }

    private function makePublishedVersion(
        BusinessDomain $domain,
        string $number,
        bool $makeDefault,
    ): BusinessDomainVersion {
        $version = $domain->versions()->create(['version' => $number]);
        $code = 'products-'.str_replace('.', '-', $number);
        $version->categoryTemplates()->create([
            'parent_id' => null,
            'code' => $code,
            'name' => 'Produits '.$number,
            'slug' => $code,
            'sort_order' => 1,
            'is_assignable' => true,
            'is_active' => true,
        ]);

        return app(PublishBusinessDomainVersion::class)->handle($version, $makeDefault);
    }
}
