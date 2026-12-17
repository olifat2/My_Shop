<?php

namespace Tests\Feature;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryTemplate;
use App\Services\BusinessDomains\PublishBusinessDomainVersion;
use Database\Seeders\HaircareDomainSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BusinessDomainFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_domain_version_and_category_relationships_work(): void
    {
        $domain = BusinessDomain::create([
            'code' => 'haircare-test',
            'name' => 'Domaine capillaire de test',
            'is_active' => true,
        ]);

        $version = $domain->versions()->create([
            'version' => '1.0.0',
        ]);

        $root = $version->categoryTemplates()->create([
            'code' => 'hair-extensions',
            'name' => 'Mèches et extensions',
            'slug' => 'meches-et-extensions',
            'is_assignable' => false,
        ]);

        $child = $root->children()->create([
            'business_domain_version_id' => $version->id,
            'code' => 'braids',
            'name' => 'Mèches à tresser',
            'slug' => 'meches-a-tresser',
            'is_assignable' => true,
        ]);

        $this->assertSame($domain->id, $version->domain->id);
        $this->assertSame($version->id, $child->domainVersion->id);
        $this->assertSame($root->id, $child->parent->id);
        $this->assertTrue($root->children->contains('id', $child->id));
    }

    public function test_domain_code_is_unique(): void
    {
        BusinessDomain::create(['code' => 'haircare', 'name' => 'Capillaire']);

        $this->expectException(QueryException::class);

        BusinessDomain::create(['code' => 'haircare', 'name' => 'Autre domaine']);
    }

    public function test_version_number_is_unique_inside_a_domain(): void
    {
        $domain = BusinessDomain::create(['code' => 'haircare', 'name' => 'Capillaire']);
        $domain->versions()->create(['version' => '1.0.0']);

        $this->expectException(QueryException::class);

        $domain->versions()->create(['version' => '1.0.0']);
    }

    public function test_only_one_default_version_can_exist_per_domain(): void
    {
        $domain = BusinessDomain::create(['code' => 'haircare', 'name' => 'Capillaire']);
        $firstVersion = $domain->versions()->create(['version' => '1.0.0']);
        $secondVersion = $domain->versions()->create(['version' => '1.1.0']);
        $this->addSelectableCategory($firstVersion, 'products');
        $this->addSelectableCategory($secondVersion, 'products');

        $publisher = app(PublishBusinessDomainVersion::class);
        $publisher->handle($firstVersion, true);
        $secondPublished = $publisher->handle($secondVersion, false);

        $this->expectException(QueryException::class);

        $secondPublished->is_default_for_new_stores = true;
        $secondPublished->save();
    }

    public function test_publishing_a_new_default_version_replaces_the_previous_default_atomically(): void
    {
        $domain = BusinessDomain::create(['code' => 'haircare', 'name' => 'Capillaire']);
        $firstVersion = $domain->versions()->create(['version' => '1.0.0']);
        $secondVersion = $domain->versions()->create(['version' => '1.1.0']);
        $this->addSelectableCategory($firstVersion, 'products');
        $this->addSelectableCategory($secondVersion, 'products');

        $publisher = app(PublishBusinessDomainVersion::class);
        $publishedFirst = $publisher->handle($firstVersion, true);
        $publishedSecond = $publisher->handle($secondVersion, true);

        $this->assertTrue($publishedSecond->isPublished());
        $this->assertTrue($publishedSecond->is_default_for_new_stores);
        $this->assertFalse($publishedFirst->fresh()->is_default_for_new_stores);
        $this->assertSame($publishedSecond->id, $domain->fresh()->defaultVersion->id);
    }

    public function test_database_rejects_a_parent_category_from_another_version(): void
    {
        $domain = BusinessDomain::create(['code' => 'haircare', 'name' => 'Capillaire']);
        $versionOne = $domain->versions()->create(['version' => '1.0.0']);
        $versionTwo = $domain->versions()->create(['version' => '2.0.0']);

        $parent = $versionOne->categoryTemplates()->create([
            'code' => 'family',
            'name' => 'Famille',
            'slug' => 'famille',
            'is_assignable' => false,
        ]);

        $this->expectException(QueryException::class);

        DB::table('category_templates')->insert([
            'business_domain_version_id' => $versionTwo->id,
            'parent_id' => $parent->id,
            'code' => 'child-from-other-version',
            'name' => 'Catégorie invalide',
            'slug' => 'categorie-invalide',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_category_hierarchy_is_limited_to_two_levels(): void
    {
        $domain = BusinessDomain::create(['code' => 'haircare', 'name' => 'Capillaire']);
        $version = $domain->versions()->create(['version' => '1.0.0']);
        $root = $version->categoryTemplates()->create([
            'code' => 'root',
            'name' => 'Famille',
            'slug' => 'famille',
            'is_assignable' => false,
        ]);
        $child = $root->children()->create([
            'business_domain_version_id' => $version->id,
            'code' => 'child',
            'name' => 'Catégorie',
            'slug' => 'categorie',
            'is_assignable' => true,
        ]);

        try {
            $child->children()->create([
                'business_domain_version_id' => $version->id,
                'code' => 'grandchild',
                'name' => 'Sous-catégorie interdite',
                'slug' => 'sous-categorie-interdite',
                'is_assignable' => true,
            ]);
            $this->fail('Une troisième profondeur ne doit pas être acceptée.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('category_templates', 2);
        }
    }

    public function test_postgresql_rejects_an_unknown_version_status_at_database_level(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Cette contrainte CHECK est spécifique à PostgreSQL.');
        }

        $domain = BusinessDomain::create(['code' => 'haircare', 'name' => 'Capillaire']);

        $this->expectException(QueryException::class);

        DB::table('business_domain_versions')->insert([
            'business_domain_id' => $domain->id,
            'version' => 'invalid-status',
            'status' => 'unknown',
            'is_default_for_new_stores' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_a_category_with_children_cannot_become_a_child(): void
    {
        $domain = BusinessDomain::create(['code' => 'haircare', 'name' => 'Capillaire']);
        $version = $domain->versions()->create(['version' => '1.0.0']);
        $root = $version->categoryTemplates()->create([
            'code' => 'root',
            'name' => 'Famille',
            'slug' => 'famille',
            'is_assignable' => false,
        ]);
        $root->children()->create([
            'business_domain_version_id' => $version->id,
            'code' => 'child',
            'name' => 'Catégorie',
            'slug' => 'categorie',
            'is_assignable' => true,
        ]);
        $anotherRoot = $version->categoryTemplates()->create([
            'code' => 'another-root',
            'name' => 'Autre famille',
            'slug' => 'autre-famille',
            'is_assignable' => false,
        ]);

        // The root already has a child: moving it below another root would
        // create a third category level and must be rejected.
        $root->parent_id = $anotherRoot->id;

        $this->expectException(ValidationException::class);
        $root->save();
    }

    public function test_published_version_metadata_is_immutable(): void
    {
        $domain = BusinessDomain::create([
            'code' => 'haircare',
            'name' => 'Capillaire',
        ]);

        $now = now();

        // Créer directement une version déjà publiée en base.
        $versionId = DB::table('business_domain_versions')->insertGetId([
            'business_domain_id' => $domain->id,
            'version' => '1.0.0',
            'status' => BusinessDomainVersion::STATUS_PUBLISHED,
            'is_default_for_new_stores' => false,
            'release_notes' => 'Première configuration.',
            'published_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $version = BusinessDomainVersion::query()->findOrFail($versionId);

        $this->assertSame(
            BusinessDomainVersion::STATUS_PUBLISHED,
            $version->getRawOriginal('status')
        );

        // Tenter de modifier les métadonnées.
        $version->release_notes = 'Modification interdite.';

        $this->expectException(ValidationException::class);

        $version->save();
    }

    public function test_category_templates_of_published_versions_are_immutable(): void
    {
        $domain = BusinessDomain::create(['code' => 'haircare', 'name' => 'Capillaire']);
        $version = $domain->versions()->create(['version' => '1.0.0']);
        $category = $version->categoryTemplates()->create([
            'code' => 'shampoo',
            'name' => 'Shampoings',
            'slug' => 'shampoings',
            'is_assignable' => true,
        ]);

        app(PublishBusinessDomainVersion::class)->handle($version, false);

        $category->name = 'Nom modifié';

        $this->expectException(ValidationException::class);
        $category->save();
    }

    private function addSelectableCategory(BusinessDomainVersion $version, string $code): void
    {
        $version->categoryTemplates()->create([
            'parent_id' => null,
            'code' => $code,
            'name' => ucfirst($code),
            'slug' => $code,
            'sort_order' => 1,
            'is_assignable' => true,
            'is_active' => true,
        ]);
    }

    public function test_category_cannot_be_its_own_parent(): void
    {
        $domain = BusinessDomain::create(['code' => 'haircare', 'name' => 'Capillaire']);
        $version = $domain->versions()->create(['version' => '1.0.0']);
        $category = $version->categoryTemplates()->create([
            'code' => 'root',
            'name' => 'Famille',
            'slug' => 'famille',
            'is_assignable' => false,
        ]);

        $category->parent_id = $category->id;

        $this->expectException(ValidationException::class);
        $category->save();
    }

    public function test_haircare_seeder_is_idempotent_and_keeps_initial_version_as_draft(): void
    {
        $seeder = app(HaircareDomainSeeder::class);
        $seeder->run();
        $firstCategoryCount = CategoryTemplate::query()->count();

        $seeder->run();

        $domain = BusinessDomain::query()->where('code', 'haircare')->firstOrFail();
        $version = $domain->versions()->where('version', '1.0.0')->firstOrFail();

        $this->assertSame(BusinessDomainVersion::STATUS_DRAFT, $version->status);
        $this->assertFalse($version->is_default_for_new_stores);
        $this->assertSame(1, BusinessDomain::query()->count());
        $this->assertSame(1, BusinessDomainVersion::query()->count());
        $this->assertSame($firstCategoryCount, CategoryTemplate::query()->count());
        $this->assertSame(7, $version->rootCategories()->count());
        $this->assertSame(16, $version->categoryTemplates()->whereNotNull('parent_id')->count());
    }

    public function test_seeder_does_not_mutate_a_published_version(): void
    {
        $seeder = app(HaircareDomainSeeder::class);
        $seeder->run();

        $version = BusinessDomainVersion::query()->firstOrFail();
        app(PublishBusinessDomainVersion::class)->handle($version, false);

        $categoryCount = $version->categoryTemplates()->count();
        $seeder->run();

        $this->assertSame($categoryCount, $version->fresh()->categoryTemplates()->count());
        $this->assertSame(BusinessDomainVersion::STATUS_PUBLISHED, $version->fresh()->status);
    }
}
