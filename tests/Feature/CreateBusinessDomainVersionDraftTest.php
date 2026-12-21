<?php

namespace Tests\Feature;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use App\Models\CategoryTemplate;
use App\Services\BusinessDomains\CreateBusinessDomainVersionDraft;
use App\Services\BusinessDomains\PublishBusinessDomainVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CreateBusinessDomainVersionDraftTest extends TestCase
{
    use RefreshDatabase;

    public function test_cloning_a_published_version_copies_its_categories_attributes_and_assignments(): void
    {
        [$domain, $sourceVersion, $sourceRoot, $sourceCategory, $sourceAttribute] = $this->makePublishedSourceVersion();

        $draft = app(CreateBusinessDomainVersionDraft::class)->handle(
            $domain,
            '1.1.0',
            $sourceVersion,
            'Ajout de nouvelles caractéristiques.',
        );

        $draftRoot = $draft->categoryTemplates()->where('code', 'hair-products')->firstOrFail();
        $draftCategory = $draft->categoryTemplates()->where('code', 'shampoo')->firstOrFail();
        $draftAttribute = $draft->attributeTemplates()->where('code', 'hair_type')->firstOrFail();
        $draftAssignment = $draft->categoryAttributeTemplates()->firstOrFail();

        $this->assertSame(BusinessDomainVersion::STATUS_DRAFT, $draft->status);
        $this->assertNull($draft->published_at);
        $this->assertFalse($draft->is_default_for_new_stores);
        $this->assertSame('Ajout de nouvelles caractéristiques.', $draft->release_notes);

        $this->assertSame(2, $draft->categoryTemplates()->count());
        $this->assertSame(1, $draft->attributeTemplates()->count());
        $this->assertSame(1, $draft->categoryAttributeTemplates()->count());

        $this->assertNotSame($sourceRoot->id, $draftRoot->id);
        $this->assertNotSame($sourceCategory->id, $draftCategory->id);
        $this->assertNotSame($sourceAttribute->id, $draftAttribute->id);
        $this->assertNull($draftRoot->parent_id);
        $this->assertSame($draftRoot->id, $draftCategory->parent_id);

        $this->assertSame($draft->id, $draftCategory->business_domain_version_id);
        $this->assertSame($draftCategory->id, $draftAssignment->category_template_id);
        $this->assertSame($draftAttribute->id, $draftAssignment->attribute_template_id);
        $this->assertSame($draft->id, $draftAssignment->business_domain_version_id);
        $this->assertSame('variant', $draftAssignment->value_scope);
        $this->assertTrue($draftAssignment->is_required);
        $this->assertSame(
            [
                ['value' => 'natural', 'label' => 'Naturel'],
                ['value' => 'relaxed', 'label' => 'Défrisé'],
            ],
            array_map(
                fn (array $option): array => [
                    'value' => $option['value'],
                    'label' => $option['label'],
                ],
                $draftAttribute->options,
            )
        );

        $this->assertSame(BusinessDomainVersion::STATUS_PUBLISHED, $sourceVersion->fresh()->status);
        $this->assertSame(2, $sourceVersion->categoryTemplates()->count());
        $this->assertSame(1, $sourceVersion->attributeTemplates()->count());
        $this->assertSame(1, $sourceVersion->categoryAttributeTemplates()->count());
    }

    public function test_draft_creation_rejects_a_source_version_that_is_not_published(): void
    {
        $domain = $this->makeDomain();
        $sourceVersion = $domain->versions()->create(['version' => '1.0.0']);

        try {
            app(CreateBusinessDomainVersionDraft::class)->handle($domain, '1.1.0', $sourceVersion);
            $this->fail('Une version brouillon ne doit pas servir de source.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('source_version', $exception->errors());
            $this->assertSame(1, $domain->versions()->count());
        }
    }

    public function test_draft_creation_rejects_a_source_from_another_domain(): void
    {
        $domain = $this->makeDomain('haircare');
        $otherDomain = $this->makeDomain('skincare');
        $sourceVersion = $otherDomain->versions()->create([
            'version' => '1.0.0',
            'status' => BusinessDomainVersion::STATUS_DRAFT,
        ]);

        try {
            app(CreateBusinessDomainVersionDraft::class)->handle($domain, '1.1.0', $sourceVersion);
            $this->fail('Une version d’un autre domaine ne doit pas être copiée.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('source_version', $exception->errors());
            $this->assertSame(0, $domain->versions()->count());
        }
    }

    public function test_draft_creation_rejects_a_duplicate_version_number(): void
    {
        [$domain, $sourceVersion] = $this->makePublishedSourceVersion();
        $domain->versions()->create(['version' => '1.1.0']);

        try {
            app(CreateBusinessDomainVersionDraft::class)->handle($domain, '1.1.0', $sourceVersion);
            $this->fail('Un identifiant de version déjà utilisé doit être refusé.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('version', $exception->errors());
            $this->assertSame(2, $domain->versions()->count());
        }
    }

    private function makeDomain(string $code = 'haircare'): BusinessDomain
    {
        return BusinessDomain::query()->create([
            'code' => $code,
            'name' => ucfirst($code),
            'is_active' => true,
        ]);
    }

    /**
     * @return array{BusinessDomain, BusinessDomainVersion, CategoryTemplate, CategoryTemplate, AttributeTemplate}
     */
    private function makePublishedSourceVersion(): array
    {
        $domain = $this->makeDomain('haircare');
        $sourceVersion = $domain->versions()->create([
            'version' => '1.0.0',
            'release_notes' => 'Version initiale.',
        ]);

        $sourceRoot = CategoryTemplate::query()->create([
            'business_domain_version_id' => $sourceVersion->id,
            'code' => 'hair-products',
            'name' => 'Produits capillaires',
            'slug' => 'hair-products',
            'is_assignable' => false,
            'is_active' => true,
        ]);

        $sourceCategory = CategoryTemplate::query()->create([
            'business_domain_version_id' => $sourceVersion->id,
            'parent_id' => $sourceRoot->id,
            'code' => 'shampoo',
            'name' => 'Shampoings',
            'slug' => 'shampoo',
            'is_assignable' => true,
            'is_active' => true,
        ]);

        $sourceAttribute = AttributeTemplate::query()->create([
            'business_domain_version_id' => $sourceVersion->id,
            'code' => 'hair_type',
            'name' => 'Type de cheveux',
            'data_type' => AttributeTemplate::TYPE_SINGLE_SELECT,
            'unit_code' => null,
            'options' => [
                ['value' => 'natural', 'label' => 'Naturel'],
                ['value' => 'relaxed', 'label' => 'Défrisé'],
            ],
            'is_active' => true,
        ]);

        CategoryAttributeTemplate::query()->create([
            'business_domain_version_id' => $sourceVersion->id,
            'category_template_id' => $sourceCategory->id,
            'attribute_template_id' => $sourceAttribute->id,
            'value_scope' => CategoryAttributeTemplate::SCOPE_VARIANT,
            'is_required' => true,
            'sort_order' => 2,
        ]);

        $publishedVersion = app(PublishBusinessDomainVersion::class)->handle($sourceVersion, false);

        return [$domain, $publishedVersion, $sourceRoot, $sourceCategory, $sourceAttribute];
    }
}
