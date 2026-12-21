<?php

namespace Tests\Feature;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Services\BusinessDomains\PublishBusinessDomainVersion;
use App\Services\BusinessDomains\SetDefaultBusinessDomainVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BusinessDomainLifecycleCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_publish_command_validates_and_publishes_a_draft_version_as_default(): void
    {
        [$domain, $version] = $this->makeDraftVersion();
        $this->addSelectableCategory($version);

        $this->artisan('myshop:domain:publish', [
            'domain' => $domain->code,
            'version' => $version->version,
            '--default' => true,
            '--yes' => true,
        ])->assertExitCode(0);

        $published = $version->fresh();

        $this->assertSame(BusinessDomainVersion::STATUS_PUBLISHED, $published->status);
        $this->assertNotNull($published->published_at);
        $this->assertTrue($published->is_default_for_new_stores);
    }

    public function test_publish_command_refuses_an_invalid_draft_and_leaves_it_unpublished(): void
    {
        [$domain, $version] = $this->makeDraftVersion();

        $this->artisan('myshop:domain:publish', [
            'domain' => $domain->code,
            'version' => $version->version,
            '--default' => true,
            '--yes' => true,
        ])->assertExitCode(1);

        $this->assertSame(BusinessDomainVersion::STATUS_DRAFT, $version->fresh()->status);
        $this->assertFalse($version->fresh()->is_default_for_new_stores);
    }

    public function test_set_default_command_promotes_an_already_published_version(): void
    {
        [$domain, $firstVersion] = $this->makeDraftVersion('1.0.0');
        $this->addSelectableCategory($firstVersion, 'products-v1');
        $firstVersion = app(PublishBusinessDomainVersion::class)->handle($firstVersion, true);

        $secondVersion = $domain->versions()->create(['version' => '1.1.0']);
        $this->addSelectableCategory($secondVersion, 'products-v2');
        $secondVersion = app(PublishBusinessDomainVersion::class)->handle($secondVersion, false);

        $this->artisan('myshop:domain:set-default', [
            'domain' => $domain->code,
            'version' => $secondVersion->version,
            '--yes' => true,
        ])->assertExitCode(0);

        $this->assertFalse($firstVersion->fresh()->is_default_for_new_stores);
        $this->assertTrue($secondVersion->fresh()->is_default_for_new_stores);
    }

    public function test_set_default_service_rejects_a_draft_without_changing_the_current_default(): void
    {
        [$domain, $defaultVersion] = $this->makeDraftVersion('1.0.0');
        $this->addSelectableCategory($defaultVersion);
        $defaultVersion = app(PublishBusinessDomainVersion::class)->handle($defaultVersion, true);

        $draftVersion = $domain->versions()->create(['version' => '1.1.0']);

        try {
            app(SetDefaultBusinessDomainVersion::class)->handle($draftVersion);
            $this->fail('Une version brouillon ne doit pas devenir la version par défaut.');
        } catch (ValidationException) {
            $this->assertTrue($defaultVersion->fresh()->is_default_for_new_stores);
            $this->assertFalse($draftVersion->fresh()->is_default_for_new_stores);
        }
    }

    public function test_set_default_service_rejects_an_inactive_domain_without_clearing_its_previous_default(): void
    {
        [$domain, $defaultVersion] = $this->makeDraftVersion('1.0.0');
        $this->addSelectableCategory($defaultVersion, 'products-v1');
        $defaultVersion = app(PublishBusinessDomainVersion::class)->handle($defaultVersion, true);

        $candidate = $domain->versions()->create(['version' => '1.1.0']);
        $this->addSelectableCategory($candidate, 'products-v2');
        $candidate = app(PublishBusinessDomainVersion::class)->handle($candidate, false);

        $domain->is_active = false;
        $domain->save();

        try {
            app(SetDefaultBusinessDomainVersion::class)->handle($candidate);
            $this->fail('Un domaine inactif ne doit pas recevoir une nouvelle version par défaut.');
        } catch (ValidationException) {
            $this->assertTrue($defaultVersion->fresh()->is_default_for_new_stores);
            $this->assertFalse($candidate->fresh()->is_default_for_new_stores);
        }
    }

    /** @return array{BusinessDomain, BusinessDomainVersion} */
    private function makeDraftVersion(string $versionNumber = '1.0.0'): array
    {
        $suffix = strtolower(bin2hex(random_bytes(4)));

        $domain = BusinessDomain::query()->create([
            'code' => 'cli-domain-'.$suffix,
            'name' => 'Domaine CLI '.$suffix,
            'is_active' => true,
        ]);

        $version = $domain->versions()->create([
            'version' => $versionNumber,
            'status' => BusinessDomainVersion::STATUS_DRAFT,
            'is_default_for_new_stores' => false,
            'release_notes' => 'Configuration de test.',
        ]);

        return [$domain, $version];
    }

    private function addSelectableCategory(
        BusinessDomainVersion $version,
        string $code = 'products'
    ): void {
        $version->categoryTemplates()->create([
            'code' => $code,
            'name' => ucfirst(str_replace('-', ' ', $code)),
            'slug' => $code,
            'sort_order' => 1,
            'is_assignable' => true,
            'is_active' => true,
        ]);
    }
}
