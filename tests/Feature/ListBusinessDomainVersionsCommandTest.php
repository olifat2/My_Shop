<?php

namespace Tests\Feature;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Services\BusinessDomains\DeprecateBusinessDomainVersion;
use App\Services\BusinessDomains\PublishBusinessDomainVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListBusinessDomainVersionsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_lists_published_draft_and_deprecated_versions(): void
    {
        $domain = $this->makeDomain('haircare');

        $published = $this->makeVersion($domain, '1.0.0');
        $this->addSelectableCategory($published, 'products-v1');
        $published = app(PublishBusinessDomainVersion::class)->handle($published, true);

        $draft = $this->makeVersion($domain, '1.1.0');

        $deprecated = $this->makeVersion($domain, '0.9.0');
        $this->addSelectableCategory($deprecated, 'products-v09');
        $deprecated = app(PublishBusinessDomainVersion::class)->handle($deprecated, false);
        app(DeprecateBusinessDomainVersion::class)->handle($deprecated, 'Remplacée par 1.0.0.');

        $versionsBefore = BusinessDomainVersion::query()->count();

        $this->artisan('myshop:domain:versions')
            ->expectsOutputToContain('haircare')
            ->expectsOutputToContain('1.0.0')
            ->expectsOutputToContain('1.1.0')
            ->expectsOutputToContain('0.9.0')
            ->expectsOutputToContain('Publiée')
            ->expectsOutputToContain('Brouillon')
            ->expectsOutputToContain('Dépréciée')
            ->expectsOutputToContain('Remplacée par 1.0.0.')
            ->expectsOutputToContain('Oui')
            ->expectsOutputToContain('3 version(s)')
            ->assertExitCode(0);

        $this->assertSame($versionsBefore, BusinessDomainVersion::query()->count());
        $this->assertSame(BusinessDomainVersion::STATUS_DRAFT, $draft->fresh()->status);
        $this->assertTrue($published->fresh()->is_default_for_new_stores);
    }

    public function test_command_can_filter_versions_by_domain_code(): void
    {
        $firstDomain = $this->makeDomain('haircare');
        $secondDomain = $this->makeDomain('electronics');

        $this->makeVersion($firstDomain, '1.0.0');
        $this->makeVersion($secondDomain, '2.0.0');

        $this->artisan('myshop:domain:versions', [
            'domain' => 'electronics',
        ])
            ->expectsOutputToContain('electronics')
            ->expectsOutputToContain('2.0.0')
            ->doesntExpectOutputToContain('haircare')
            ->doesntExpectOutputToContain('1.0.0')
            ->assertExitCode(0);
    }

    public function test_command_reports_unknown_domain_code(): void
    {
        $this->artisan('myshop:domain:versions', [
            'domain' => 'unknown-domain',
        ])
            ->expectsOutputToContain('Aucun domaine ne possède')
            ->assertExitCode(1);
    }

    public function test_command_reports_a_domain_without_versions(): void
    {
        $domain = $this->makeDomain('empty-domain');

        $this->artisan('myshop:domain:versions', [
            'domain' => $domain->code,
        ])
            ->expectsOutputToContain('Aucune version n’est enregistrée')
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

    private function makeVersion(BusinessDomain $domain, string $number): BusinessDomainVersion
    {
        return $domain->versions()->create([
            'version' => $number,
            'status' => BusinessDomainVersion::STATUS_DRAFT,
            'is_default_for_new_stores' => false,
            'release_notes' => 'Version de test.',
        ]);
    }

    private function addSelectableCategory(BusinessDomainVersion $version, string $code): void
    {
        $version->categoryTemplates()->create([
            'parent_id' => null,
            'code' => $code,
            'name' => ucfirst(str_replace('-', ' ', $code)),
            'slug' => $code,
            'sort_order' => 1,
            'is_assignable' => true,
            'is_active' => true,
        ]);
    }
}
