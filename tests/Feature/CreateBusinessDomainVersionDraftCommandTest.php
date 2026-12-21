<?php

namespace Tests\Feature;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Services\BusinessDomains\PublishBusinessDomainVersion;
use Database\Seeders\HaircareAttributeSeeder;
use Database\Seeders\HaircareDomainSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateBusinessDomainVersionDraftCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_a_draft_by_copying_the_selected_published_version(): void
    {
        $this->seed(HaircareDomainSeeder::class);
        $this->seed(HaircareAttributeSeeder::class);

        $domain = BusinessDomain::query()->where('code', 'haircare')->firstOrFail();
        $sourceVersion = $domain->versions()->where('version', '1.0.0')->firstOrFail();
        app(PublishBusinessDomainVersion::class)->handle($sourceVersion, true);

        $this->artisan('myshop:domain:version:create', [
            'domain' => 'haircare',
            'version' => '1.1.0',
            '--from' => '1.0.0',
            '--notes' => 'Copie de travail pour la version suivante.',
            '--yes' => true,
        ])->assertExitCode(0);

        $draft = $domain->versions()->where('version', '1.1.0')->firstOrFail();

        $this->assertSame(BusinessDomainVersion::STATUS_DRAFT, $draft->status);
        $this->assertFalse($draft->is_default_for_new_stores);
        $this->assertSame('Copie de travail pour la version suivante.', $draft->release_notes);
        $this->assertSame(23, $draft->categoryTemplates()->count());
        $this->assertSame(15, $draft->attributeTemplates()->count());
        $this->assertSame(87, $draft->categoryAttributeTemplates()->count());
        $this->assertSame(BusinessDomainVersion::STATUS_PUBLISHED, $sourceVersion->fresh()->status);
        $this->assertTrue($sourceVersion->fresh()->is_default_for_new_stores);
    }
}
