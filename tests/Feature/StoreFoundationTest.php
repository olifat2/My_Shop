<?php

namespace Tests\Feature;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryTemplate;
use App\Models\Store;
use App\Models\StoreCategory;
use App\Models\StoreUser;
use App\Models\User;
use App\Policies\StoreCategoryPolicy;
use App\Policies\StorePolicy;
use App\Services\BusinessDomains\PublishBusinessDomainVersion;
use App\Services\Stores\CreateStore;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StoreFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_creation_atomically_creates_store_manager_and_local_category_tree(): void
    {
        $version = $this->makeDomainVersion();
        $manager = User::factory()->create();

        $store = app(CreateStore::class)->handle($manager, [
            'business_domain_version_id' => $version->id,
            'name' => 'Élégance Hair',
            'slug' => 'elegance-hair',
            'description' => 'Boutique de produits capillaires.',
        ]);

        $this->assertDatabaseHas('stores', [
            'id' => $store->id,
            'business_domain_version_id' => $version->id,
            'slug' => 'elegance-hair',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('store_users', [
            'store_id' => $store->id,
            'user_id' => $manager->id,
            'role' => StoreUser::ROLE_MANAGER,
            'is_active' => true,
        ]);

        $localRoot = StoreCategory::query()
            ->where('store_id', $store->id)
            ->where('code', 'hair-extensions')
            ->firstOrFail();
        $localChild = StoreCategory::query()
            ->where('store_id', $store->id)
            ->where('code', 'crochet-braids')
            ->firstOrFail();

        $this->assertNull($localRoot->parent_id);
        $this->assertSame((int) $localRoot->id, (int) $localChild->parent_id);
        $this->assertSame((int) $version->id, (int) $localChild->business_domain_version_id);
        $this->assertSame((int) $localChild->category_template_id, (int) $localChild->categoryTemplate->id);
        $this->assertSame(3, $store->categories()->count());
        $this->assertSame(1, $store->managerMembership()->count());
    }

    public function test_same_user_can_manage_more_than_one_store(): void
    {
        $version = $this->makeDomainVersion();
        $manager = User::factory()->create();
        $service = app(CreateStore::class);

        $first = $service->handle($manager, [
            'business_domain_version_id' => $version->id,
            'name' => 'Boutique A',
            'slug' => 'boutique-a',
        ]);
        $second = $service->handle($manager, [
            'business_domain_version_id' => $version->id,
            'name' => 'Boutique B',
            'slug' => 'boutique-b',
        ]);

        $this->assertNotSame($first->id, $second->id);
        $this->assertDatabaseCount('store_users', 2);
        $this->assertSame(2, StoreUser::query()->where('user_id', $manager->id)->count());
    }

    public function test_creation_rejects_a_draft_domain_version_without_partial_records(): void
    {
        $version = $this->makeDomainVersion(published: false);
        $manager = User::factory()->create();

        try {
            app(CreateStore::class)->handle($manager, [
                'business_domain_version_id' => $version->id,
                'name' => 'Boutique brouillon',
                'slug' => 'boutique-brouillon',
            ]);
            $this->fail('Une version brouillon ne doit pas pouvoir créer une boutique.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('stores', 0);
            $this->assertDatabaseCount('store_users', 0);
            $this->assertDatabaseCount('store_categories', 0);
        }
    }

    public function test_creation_rejects_an_inactive_business_domain(): void
    {
        $version = $this->makeDomainVersion();

        $version->domain()->update([
            'is_active' => false,
        ]);

        $manager = User::factory()->create();

        try {
            app(CreateStore::class)->handle($manager, [
                'business_domain_version_id' => $version->id,
                'name' => 'Boutique inactive',
                'slug' => 'boutique-inactive',
            ]);
            $this->fail('Un domaine inactif ne doit pas être attribué à une nouvelle boutique.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('stores', 0);
            $this->assertDatabaseCount('store_users', 0);
        }
    }

    public function test_creation_rolls_back_when_the_published_version_has_no_active_categories(): void
    {
        $version = $this->makeDomainVersion();

        DB::table('category_templates')
            ->where('business_domain_version_id', $version->id)
            ->where('is_active', true)
            ->update([
                'is_active' => false,
                'updated_at' => now(),
            ]);

        $manager = User::factory()->create();

        try {
            app(CreateStore::class)->handle($manager, [
                'business_domain_version_id' => $version->id,
                'name' => 'Boutique sans catégories',
                'slug' => 'boutique-sans-categories',
            ]);
            $this->fail('Une version sans catégorie active ne doit pas initialiser une boutique.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('stores', 0);
            $this->assertDatabaseCount('store_users', 0);
            $this->assertDatabaseCount('store_categories', 0);
        }
    }

    public function test_active_child_cannot_be_copied_when_its_parent_is_inactive(): void
    {
        $version = $this->makeDomainVersion(published: false);
        $root = CategoryTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->where('code', 'hair-extensions')
            ->firstOrFail();
        $root->is_active = false;
        $root->save();
        // Simule une ancienne donnée incohérente afin de conserver le test
        // défensif de CreateStore, même si la publication normale la bloque.
        DB::table('business_domain_versions')
            ->where('id', $version->id)
            ->update([
                'status' => BusinessDomainVersion::STATUS_PUBLISHED,
                'published_at' => now(),
            ]);
        $manager = User::factory()->create();

        try {
            app(CreateStore::class)->handle($manager, [
                'business_domain_version_id' => $version->id,
                'name' => 'Boutique parent absent',
                'slug' => 'boutique-parent-absent',
            ]);
            $this->fail('La hiérarchie active ne doit pas contenir un enfant sans parent local.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('stores', 0);
            $this->assertDatabaseCount('store_users', 0);
            $this->assertDatabaseCount('store_categories', 0);
        }
    }

    public function test_inactive_templates_are_not_copied(): void
    {
        $version = $this->makeDomainVersion();
        $manager = User::factory()->create();

        app(CreateStore::class)->handle($manager, [
            'business_domain_version_id' => $version->id,
            'name' => 'Boutique active seulement',
            'slug' => 'boutique-active-seulement',
        ]);

        $this->assertDatabaseMissing('store_categories', [
            'store_id' => Store::query()->where('slug', 'boutique-active-seulement')->value('id'),
            'code' => 'inactive-template',
        ]);
    }

    public function test_store_slug_is_globally_unique(): void
    {
        $version = $this->makeDomainVersion();
        $service = app(CreateStore::class);

        $service->handle(User::factory()->create(), [
            'business_domain_version_id' => $version->id,
            'name' => 'Boutique première',
            'slug' => 'slug-identique',
        ]);

        $this->expectException(ValidationException::class);
        $service->handle(User::factory()->create(), [
            'business_domain_version_id' => $version->id,
            'name' => 'Boutique seconde',
            'slug' => 'slug-identique',
        ]);
    }

    public function test_store_user_pair_must_be_unique(): void
    {
        $version = $this->makeDomainVersion();
        $manager = User::factory()->create();
        $store = $this->createStore($version, $manager, 'doublon-membership');

        $this->expectException(QueryException::class);
        StoreUser::query()->create([
            'store_id' => $store->id,
            'user_id' => $manager->id,
            'role' => StoreUser::ROLE_MANAGER,
            'is_active' => false,
        ]);
    }

    public function test_database_allows_only_one_active_manager_per_store(): void
    {
        $version = $this->makeDomainVersion();
        $manager = User::factory()->create();
        $store = $this->createStore($version, $manager, 'manager-unique');
        $secondUser = User::factory()->create();

        $this->expectException(QueryException::class);
        StoreUser::query()->create([
            'store_id' => $store->id,
            'user_id' => $secondUser->id,
            'role' => StoreUser::ROLE_MANAGER,
            'is_active' => true,
        ]);
    }

    public function test_database_check_rejects_roles_other_than_manager(): void
    {
        $version = $this->makeDomainVersion();
        $manager = User::factory()->create();
        $store = $this->createStore($version, $manager, 'role-check');
        $otherUser = User::factory()->create();

        $this->expectException(QueryException::class);
        DB::table('store_users')->insert([
            'store_id' => $store->id,
            'user_id' => $otherUser->id,
            'role' => 'staff',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_database_allows_null_source_for_future_custom_categories(): void
    {
        $version = $this->makeDomainVersion();
        $store = $this->createStore($version, User::factory()->create(), 'future-custom-categories');

        foreach (['custom-one', 'custom-two'] as $code) {
            DB::table('store_categories')->insert([
                'store_id' => $store->id,
                'business_domain_version_id' => $version->id,
                'category_template_id' => null,
                'parent_id' => null,
                'code' => $code,
                'name' => $code,
                'slug' => $code,
                'description' => null,
                'sort_order' => 20,
                'is_assignable' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->assertSame(2, DB::table('store_categories')
            ->where('store_id', $store->id)
            ->whereNull('category_template_id')
            ->count());
    }

    public function test_database_rejects_a_category_with_negative_sort_order(): void
    {
        $version = $this->makeDomainVersion();
        $store = $this->createStore($version, User::factory()->create(), 'negative-order');
        $template = CategoryTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->where('code', 'inactive-template')
            ->firstOrFail();

        $row = $this->rawStoreCategory(
            storeId: $store->id,
            versionId: $version->id,
            templateId: $template->id,
            code: 'negative-order',
            slug: 'negative-order'
        );
        $row['sort_order'] = -1;

        $this->expectException(QueryException::class);
        DB::table('store_categories')->insert($row);
    }

    public function test_database_rejects_a_category_as_its_own_parent(): void
    {
        $version = $this->makeDomainVersion();
        $store = $this->createStore($version, User::factory()->create(), 'self-parent');
        $template = CategoryTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->where('code', 'inactive-template')
            ->firstOrFail();
        $id = ((int) (DB::table('store_categories')->max('id') ?? 0)) + 1000;
        $row = $this->rawStoreCategory(
            storeId: $store->id,
            versionId: $version->id,
            templateId: $template->id,
            parentId: $id,
            code: 'self-parent',
            slug: 'self-parent'
        );
        $row['id'] = $id;

        $this->expectException(QueryException::class);
        DB::table('store_categories')->insert($row);
    }

    public function test_manager_membership_cannot_be_deactivated_or_removed_through_the_v1_model(): void
    {
        $version = $this->makeDomainVersion();
        $manager = User::factory()->create();
        $store = $this->createStore($version, $manager, 'membership-immutable');
        $membership = $store->storeUsers()->firstOrFail();

        $this->expectException(ValidationException::class);
        $membership->is_active = false;
        $membership->save();
    }

    public function test_database_rejects_a_source_category_from_another_domain_version(): void
    {
        $firstVersion = $this->makeDomainVersion(suffix: 'first');
        $secondVersion = $this->makeDomainVersion(suffix: 'second');
        $store = $this->createStore($firstVersion, User::factory()->create(), 'wrong-source-version');
        $foreignTemplate = CategoryTemplate::query()
            ->where('business_domain_version_id', $secondVersion->id)
            ->where('code', 'crochet-braids')
            ->firstOrFail();

        $this->expectException(QueryException::class);
        DB::table('store_categories')->insert($this->rawStoreCategory(
            storeId: $store->id,
            versionId: $firstVersion->id,
            templateId: $foreignTemplate->id,
            code: 'foreign-template',
            slug: 'foreign-template'
        ));
    }

    public function test_database_rejects_a_parent_from_another_store(): void
    {
        $version = $this->makeDomainVersion();
        $firstStore = $this->createStore($version, User::factory()->create(), 'parent-store-one');
        $secondStore = $this->createStore($version, User::factory()->create(), 'parent-store-two');
        $foreignParent = $secondStore->categories()->whereNull('parent_id')->firstOrFail();
        // This inactive template was not copied to either store, so the source-template
        // uniqueness constraint cannot mask the cross-store parent constraint.
        $template = CategoryTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->where('code', 'inactive-template')
            ->firstOrFail();

        $this->expectException(QueryException::class);
        DB::table('store_categories')->insert($this->rawStoreCategory(
            storeId: $firstStore->id,
            versionId: $version->id,
            templateId: $template->id,
            parentId: $foreignParent->id,
            code: 'wrong-store-parent',
            slug: 'wrong-store-parent'
        ));
    }

    public function test_database_rejects_duplicate_category_template_for_one_store(): void
    {
        $version = $this->makeDomainVersion();
        $store = $this->createStore($version, User::factory()->create(), 'duplicate-template');
        $template = CategoryTemplate::query()
            ->where('business_domain_version_id', $version->id)
            ->where('code', 'crochet-braids')
            ->firstOrFail();

        $this->expectException(QueryException::class);
        StoreCategory::query()->create([
            'store_id' => $store->id,
            'business_domain_version_id' => $version->id,
            'category_template_id' => $template->id,
            'parent_id' => null,
            'code' => 'duplicate-source',
            'name' => 'Duplicate source',
            'slug' => 'duplicate-source',
            'sort_order' => 10,
            'is_assignable' => true,
            'is_active' => true,
        ]);
    }

    public function test_store_category_models_are_read_only_in_v1(): void
    {
        $version = $this->makeDomainVersion();
        $store = $this->createStore($version, User::factory()->create(), 'readonly-category');
        $category = $store->categories()->firstOrFail();

        try {
            $category->name = 'Renamed';
            $category->save();
            $this->fail('Une catégorie ne doit pas pouvoir être modifiée en V1.');
        } catch (ValidationException) {
            $this->assertDatabaseMissing('store_categories', [
                'id' => $category->id,
                'name' => 'Renamed',
            ]);
        }
    }

    public function test_v1_model_rejects_a_custom_category_without_source_template(): void
    {
        $version = $this->makeDomainVersion();
        $store = $this->createStore($version, User::factory()->create(), 'custom-category-disabled');

        $this->expectException(ValidationException::class);
        StoreCategory::query()->create([
            'store_id' => $store->id,
            'business_domain_version_id' => $version->id,
            'category_template_id' => null,
            'parent_id' => null,
            'code' => 'custom-category',
            'name' => 'Custom category',
            'slug' => 'custom-category',
            'sort_order' => 10,
            'is_assignable' => true,
            'is_active' => true,
        ]);
    }

    public function test_store_domain_version_cannot_be_changed_by_an_ordinary_model_update(): void
    {
        $firstVersion = $this->makeDomainVersion(suffix: 'original');
        $secondVersion = $this->makeDomainVersion(suffix: 'replacement');
        $store = $this->createStore($firstVersion, User::factory()->create(), 'immutable-version');

        $this->expectException(ValidationException::class);
        $store->business_domain_version_id = $secondVersion->id;
        $store->save();
    }

    public function test_store_policy_requires_an_active_manager_membership(): void
    {
        $version = $this->makeDomainVersion();
        $manager = User::factory()->create();
        $store = $this->createStore($version, $manager, 'policy-store');
        $outsider = User::factory()->create();
        $policy = new StorePolicy();

        $this->assertTrue($policy->view($manager, $store));
        $this->assertFalse($policy->view($outsider, $store));

        DB::table('store_users')
            ->where('store_id', $store->id)
            ->where('user_id', $manager->id)
            ->update(['is_active' => false]);
        $this->assertFalse($policy->view($manager, $store));
    }

    public function test_store_category_policy_allows_read_only_access_for_the_manager(): void
    {
        $version = $this->makeDomainVersion();
        $manager = User::factory()->create();
        $store = $this->createStore($version, $manager, 'category-policy');
        $category = $store->categories()->firstOrFail();
        $outsider = User::factory()->create();
        $policy = new StoreCategoryPolicy();

        $this->assertTrue($policy->viewAny($manager, $store));
        $this->assertTrue($policy->view($manager, $category));
        $this->assertFalse($policy->viewAny($outsider, $store));
        $this->assertFalse($policy->view($outsider, $category));
        $this->assertFalse($policy->create($manager, $store));
        $this->assertFalse($policy->update($manager, $category));
        $this->assertFalse($policy->delete($manager, $category));
    }

    private function createStore(BusinessDomainVersion $version, User $manager, string $slug): Store
    {
        return app(CreateStore::class)->handle($manager, [
            'business_domain_version_id' => $version->id,
            'name' => 'Store '.str_replace('-', ' ', $slug),
            'slug' => $slug,
        ]);
    }

    private function makeDomainVersion(
        string $suffix = 'main',
        bool $domainActive = true,
        bool $published = true,
        bool $withCategories = true
    ): BusinessDomainVersion {
        $domain = BusinessDomain::query()->create([
            'code' => 'domain-'.$suffix,
            'name' => 'Domain '.$suffix,
            'is_active' => $domainActive,
        ]);

        $version = BusinessDomainVersion::query()->create([
            'business_domain_id' => $domain->id,
            'version' => '1.0.0',
            'status' => BusinessDomainVersion::STATUS_DRAFT,
            'is_default_for_new_stores' => false,
        ]);

        if ($withCategories) {
            $root = CategoryTemplate::query()->create([
                'business_domain_version_id' => $version->id,
                'parent_id' => null,
                'code' => 'hair-extensions',
                'name' => 'Mèches et extensions',
                'slug' => 'meches-et-extensions',
                'sort_order' => 1,
                'is_assignable' => false,
                'is_active' => true,
            ]);

            CategoryTemplate::query()->create([
                'business_domain_version_id' => $version->id,
                'parent_id' => $root->id,
                'code' => 'crochet-braids',
                'name' => 'Mèches pour crochet',
                'slug' => 'meches-pour-crochet',
                'sort_order' => 1,
                'is_assignable' => true,
                'is_active' => true,
            ]);

            CategoryTemplate::query()->create([
                'business_domain_version_id' => $version->id,
                'parent_id' => $root->id,
                'code' => 'braided-fibers',
                'name' => 'Fibres à tresser',
                'slug' => 'fibres-a-tresser',
                'sort_order' => 2,
                'is_assignable' => true,
                'is_active' => true,
            ]);

            CategoryTemplate::query()->create([
                'business_domain_version_id' => $version->id,
                'parent_id' => null,
                'code' => 'inactive-template',
                'name' => 'Inactive template',
                'slug' => 'inactive-template',
                'sort_order' => 2,
                'is_assignable' => true,
                'is_active' => false,
            ]);
        }

        if ($published) {
            $version = app(PublishBusinessDomainVersion::class)->handle($version, false);
        }

        return $version->fresh();
    }

    /** @return array<string, mixed> */
    private function rawStoreCategory(
        int $storeId,
        int $versionId,
        int $templateId,
        ?int $parentId = null,
        string $code = 'raw-category',
        string $slug = 'raw-category'
    ): array {
        return [
            'store_id' => $storeId,
            'business_domain_version_id' => $versionId,
            'category_template_id' => $templateId,
            'parent_id' => $parentId,
            'code' => $code,
            'name' => 'Raw category',
            'slug' => $slug,
            'description' => null,
            'sort_order' => 10,
            'is_assignable' => true,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
