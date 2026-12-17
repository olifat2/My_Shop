<?php

namespace Tests\Feature;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use App\Models\CategoryTemplate;
use App\Services\BusinessDomains\PublishBusinessDomainVersion;
use App\Services\BusinessDomains\ValidateBusinessDomainVersion;
use Database\Seeders\HaircareAttributeSeeder;
use Database\Seeders\HaircareDomainSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BusinessDomainVersionPublicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_version_cannot_be_published(): void
    {
        [, $version] = $this->makeDraftVersion();

        $result = app(ValidateBusinessDomainVersion::class)->handle($version);

        $this->assertFalse($result->isValid);
        $this->assertContains('La version doit contenir au moins une catégorie active.', $result->errors);
        $this->assertContains('La version doit proposer au moins une catégorie active sélectionnable pour les produits.', $result->errors);

        try {
            app(PublishBusinessDomainVersion::class)->handle($version, true);
            $this->fail('Une version sans catégorie ne doit pas être publiée.');
        } catch (ValidationException) {
            $this->assertSame(BusinessDomainVersion::STATUS_DRAFT, $version->fresh()->status);
            $this->assertFalse($version->fresh()->is_default_for_new_stores);
        }
    }

    public function test_minimal_version_with_one_selectable_category_can_be_published(): void
    {
        [, $version] = $this->makeDraftVersion();
        $this->addSelectableCategory($version);

        $result = app(ValidateBusinessDomainVersion::class)->handle($version);

        $this->assertTrue($result->isValid);
        $this->assertSame(1, $result->counts['categories_selectable']);
        $this->assertNotEmpty($result->warnings, 'L’absence de caractéristiques personnalisées est signalée comme avertissement.');

        $published = app(PublishBusinessDomainVersion::class)->handle($version, false);

        $this->assertSame(BusinessDomainVersion::STATUS_PUBLISHED, $published->status);
        $this->assertNotNull($published->published_at);
        $this->assertFalse($published->is_default_for_new_stores);
    }

    public function test_inactive_domain_blocks_publication_even_when_version_has_categories(): void
    {
        [, $version] = $this->makeDraftVersion(active: false);
        $this->addSelectableCategory($version);

        $result = app(ValidateBusinessDomainVersion::class)->handle($version);

        $this->assertFalse($result->isValid);
        $this->assertStringContainsString('domaine métier est inactif', implode(' ', $result->errors));

        $this->expectException(ValidationException::class);
        app(PublishBusinessDomainVersion::class)->handle($version, false);
    }

    public function test_active_child_of_inactive_parent_blocks_publication(): void
    {
        [, $version] = $this->makeDraftVersion();
        $parent = $version->categoryTemplates()->create([
            'code' => 'family',
            'name' => 'Famille',
            'slug' => 'family',
            'is_assignable' => false,
            'is_active' => true,
        ]);
        $version->categoryTemplates()->create([
            'parent_id' => $parent->id,
            'code' => 'products',
            'name' => 'Produits',
            'slug' => 'products',
            'is_assignable' => true,
            'is_active' => true,
        ]);

        $parent->is_active = false;
        $parent->save();

        $result = app(ValidateBusinessDomainVersion::class)->handle($version);

        $this->assertFalse($result->isValid);
        $this->assertStringContainsString('catégorie parente est inactive', implode(' ', $result->errors));
    }

    public function test_active_category_without_custom_attributes_is_a_warning_not_a_blocker(): void
    {
        [, $version] = $this->makeDraftVersion();
        $category = $this->addSelectableCategory($version);

        $result = app(ValidateBusinessDomainVersion::class)->handle($version);

        $this->assertTrue($result->isValid);
        $this->assertTrue(
            collect($result->warnings)->contains(fn (string $warning): bool => str_contains($warning, $category->name))
        );
    }

    public function test_assignment_to_inactive_attribute_blocks_publication(): void
    {
        [, $version] = $this->makeDraftVersion();
        $category = $this->addSelectableCategory($version);
        $attribute = $this->addTextAttribute($version);

        CategoryAttributeTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'category_template_id' => $category->id,
            'attribute_template_id' => $attribute->id,
            'value_scope' => CategoryAttributeTemplate::SCOPE_PRODUCT,
            'is_required' => false,
        ]);

        DB::table('attribute_templates')
            ->where('id', $attribute->id)
            ->update(['is_active' => false]);

        $result = app(ValidateBusinessDomainVersion::class)->handle($version);

        $this->assertFalse($result->isValid);
        $this->assertStringContainsString('caractéristique inactive', implode(' ', $result->errors));
    }

    public function test_choice_attribute_with_duplicate_option_codes_blocks_publication(): void
    {
        [, $version] = $this->makeDraftVersion();
        $category = $this->addSelectableCategory($version);
        $attribute = AttributeTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'code' => 'product_finish',
            'name' => 'Finition',
            'data_type' => AttributeTemplate::TYPE_SINGLE_SELECT,
            'unit_code' => null,
            'options' => [
                ['value' => 'matte', 'label' => 'Mat'],
                ['value' => 'glossy', 'label' => 'Brillant'],
            ],
            'is_active' => true,
        ]);

        CategoryAttributeTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'category_template_id' => $category->id,
            'attribute_template_id' => $attribute->id,
            'value_scope' => CategoryAttributeTemplate::SCOPE_PRODUCT,
            'is_required' => false,
        ]);

        // Simulates legacy/imported data that bypassed Eloquent model events.
        DB::table('attribute_templates')
            ->where('id', $attribute->id)
            ->update([
                'options' => json_encode([
                    ['value' => 'same', 'label' => 'Premier'],
                    ['value' => 'same', 'label' => 'Second'],
                ], JSON_THROW_ON_ERROR),
            ]);

        $result = app(ValidateBusinessDomainVersion::class)->handle($version);

        $this->assertFalse($result->isValid);
        $this->assertStringContainsString('même code', implode(' ', $result->errors));
    }

    public function test_seeded_haircare_version_passes_real_publication_validation(): void
    {
        $this->seed(HaircareDomainSeeder::class);
        $this->seed(HaircareAttributeSeeder::class);

        $version = BusinessDomainVersion::query()
            ->whereHas('domain', fn ($query) => $query->where('code', 'haircare'))
            ->where('version', '1.0.0')
            ->firstOrFail();

        $result = app(ValidateBusinessDomainVersion::class)->handle($version);

        $this->assertTrue($result->isValid, implode("\n", $result->errors));
        $this->assertSame(23, $result->counts['categories_active']);
        $this->assertSame(16, $result->counts['categories_selectable']);
        $this->assertSame(15, $result->counts['attributes_active']);
        $this->assertSame(87, $result->counts['assignments_active']);
        $this->assertSame([], $result->warnings);

        $published = app(PublishBusinessDomainVersion::class)->handle($version, true);

        $this->assertSame(BusinessDomainVersion::STATUS_PUBLISHED, $published->status);
        $this->assertTrue($published->is_default_for_new_stores);
    }

    public function test_direct_eloquent_transition_cannot_bypass_publication_validation(): void
    {
        [, $version] = $this->makeDraftVersion();

        $version->status = BusinessDomainVersion::STATUS_PUBLISHED;
        $version->published_at = now();

        $this->expectException(ValidationException::class);
        $version->save();
    }

    public function test_invalid_candidate_does_not_replace_existing_default_version(): void
    {
        [$domain, $firstVersion] = $this->makeDraftVersion();
        $this->addSelectableCategory($firstVersion, 'products');

        $publishedFirst = app(PublishBusinessDomainVersion::class)->handle($firstVersion, true);
        $secondVersion = $domain->versions()->create(['version' => '1.1.0']);

        try {
            app(PublishBusinessDomainVersion::class)->handle($secondVersion, true);
            $this->fail('La seconde version vide ne doit pas être publiée.');
        } catch (ValidationException) {
            $this->assertTrue($publishedFirst->fresh()->is_default_for_new_stores);
            $this->assertSame(BusinessDomainVersion::STATUS_DRAFT, $secondVersion->fresh()->status);
        }
    }

    /** @return array{BusinessDomain, BusinessDomainVersion} */
    private function makeDraftVersion(bool $active = true): array
    {
        $suffix = strtolower(bin2hex(random_bytes(4)));

        $domain = BusinessDomain::query()->create([
            'code' => 'validation-domain-'.$suffix,
            'name' => 'Domaine de validation '.$suffix,
            'is_active' => $active,
        ]);

        $version = BusinessDomainVersion::query()->create([
            'business_domain_id' => $domain->id,
            'version' => '1.0.0',
            'status' => BusinessDomainVersion::STATUS_DRAFT,
            'is_default_for_new_stores' => false,
            'release_notes' => 'Configuration de test.',
        ]);

        return [$domain, $version];
    }

    private function addSelectableCategory(
        BusinessDomainVersion $version,
        string $code = 'products'
    ): CategoryTemplate {
        return $version->categoryTemplates()->create([
            'parent_id' => null,
            'code' => $code,
            'name' => ucfirst($code),
            'slug' => $code,
            'sort_order' => 1,
            'is_assignable' => true,
            'is_active' => true,
        ]);
    }

    private function addTextAttribute(BusinessDomainVersion $version): AttributeTemplate
    {
        return AttributeTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'code' => 'material',
            'name' => 'Matière',
            'data_type' => AttributeTemplate::TYPE_TEXT,
            'unit_code' => null,
            'options' => null,
            'is_active' => true,
        ]);
    }
}
