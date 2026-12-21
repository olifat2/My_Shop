<?php

namespace Tests\Feature;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryTemplate;
use App\Services\BusinessDomains\PublishBusinessDomainVersion;
use App\Services\BusinessDomains\SaveDraftCategoryTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SaveDraftCategoryTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_root_category_in_a_draft_version(): void
    {
        $version = $this->makeDraftVersion();

        $category = app(SaveDraftCategoryTemplate::class)->create($version, [
            'code' => 'hair-products',
            'name' => 'Produits capillaires',
            'slug' => 'hair-products',
            'sort_order' => 4,
            'is_assignable' => true,
        ]);

        $this->assertModelExists($category);
        $this->assertSame($version->id, $category->business_domain_version_id);
        $this->assertNull($category->parent_id);
        $this->assertSame('hair-products', $category->code);
        $this->assertSame(4, $category->sort_order);
        $this->assertTrue($category->is_assignable);
    }

    public function test_it_creates_a_selectable_child_under_a_non_selectable_root(): void
    {
        $version = $this->makeDraftVersion();
        $root = CategoryTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'code' => 'hair-products',
            'name' => 'Produits capillaires',
            'slug' => 'hair-products',
            'is_assignable' => false,
        ]);

        $child = app(SaveDraftCategoryTemplate::class)->create($version, [
            'parent_id' => $root->id,
            'code' => 'shampoo',
            'name' => 'Shampoings',
            'slug' => 'shampoo',
            'is_assignable' => true,
        ]);

        $this->assertModelExists($child);
        $this->assertSame($root->id, $child->parent_id);
        $this->assertTrue($child->is_assignable);
    }

    public function test_it_updates_category_details_order_and_active_state(): void
    {
        $version = $this->makeDraftVersion();
        $category = CategoryTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'code' => 'hair-products',
            'name' => 'Produits capillaires',
            'slug' => 'hair-products',
            'is_assignable' => true,
        ]);

        $updated = app(SaveDraftCategoryTemplate::class)->update($category, [
            'name' => 'Soins capillaires',
            'slug' => 'soins-capillaires',
            'description' => 'Famille de produits de soin.',
            'sort_order' => 8,
            'is_active' => false,
        ]);

        $this->assertSame('Soins capillaires', $updated->name);
        $this->assertSame('soins-capillaires', $updated->slug);
        $this->assertSame('Famille de produits de soin.', $updated->description);
        $this->assertSame(8, $updated->sort_order);
        $this->assertFalse($updated->is_active);
        $this->assertSame('Soins capillaires', $category->fresh()->name);
    }

    public function test_it_rejects_category_creation_in_a_published_version(): void
    {
        $version = $this->makePublishedVersion();

        try {
            app(SaveDraftCategoryTemplate::class)->create($version, [
                'code' => 'new-category',
                'name' => 'Nouvelle catégorie',
                'slug' => 'new-category',
                'is_assignable' => true,
            ]);
            $this->fail('Une version publiée ne doit pas recevoir de catégorie.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('business_domain_version_id', $exception->errors());
        }

        $this->assertDatabaseMissing('category_templates', [
            'business_domain_version_id' => $version->id,
            'code' => 'new-category',
        ]);
    }

    public function test_it_rejects_category_updates_in_a_published_version(): void
    {
        $version = $this->makePublishedVersion();
        $category = $version->categoryTemplates()->firstOrFail();

        try {
            app(SaveDraftCategoryTemplate::class)->update($category, [
                'name' => 'Nom modifié',
            ]);
            $this->fail('Une catégorie publiée ne doit pas être modifiable.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('business_domain_version_id', $exception->errors());
        }

        $this->assertSame('Produits capillaires', $category->fresh()->name);
    }

    public function test_it_rejects_a_parent_category_from_another_version(): void
    {
        $version = $this->makeDraftVersion('1.0.0');
        $otherVersion = $version->domain()->firstOrFail()->versions()->create([
            'version' => '2.0.0',
        ]);
        $otherParent = CategoryTemplate::query()->create([
            'business_domain_version_id' => $otherVersion->id,
            'code' => 'other-root',
            'name' => 'Autre famille',
            'slug' => 'other-root',
            'is_assignable' => false,
        ]);

        try {
            app(SaveDraftCategoryTemplate::class)->create($version, [
                'parent_id' => $otherParent->id,
                'code' => 'child-category',
                'name' => 'Sous-catégorie',
                'slug' => 'child-category',
                'is_assignable' => true,
            ]);
            $this->fail('Une catégorie parente d’une autre version doit être refusée.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('parent_id', $exception->errors());
        }

        $this->assertDatabaseMissing('category_templates', [
            'business_domain_version_id' => $version->id,
            'code' => 'child-category',
        ]);
    }

    public function test_it_rejects_a_duplicate_category_code_inside_the_same_version(): void
    {
        $version = $this->makeDraftVersion();
        CategoryTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'code' => 'hair-products',
            'name' => 'Produits capillaires',
            'slug' => 'hair-products',
            'is_assignable' => true,
        ]);

        try {
            app(SaveDraftCategoryTemplate::class)->create($version, [
                'code' => 'hair-products',
                'name' => 'Autre nom',
                'slug' => 'another-slug',
                'is_assignable' => true,
            ]);
            $this->fail('Un code de catégorie déjà utilisé doit être refusé.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('code', $exception->errors());
        }

        $this->assertSame(1, $version->categoryTemplates()->count());
    }

    public function test_it_rejects_a_child_under_a_selectable_parent(): void
    {
        $version = $this->makeDraftVersion();
        $parent = CategoryTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'code' => 'selectable-root',
            'name' => 'Famille sélectionnable',
            'slug' => 'selectable-root',
            'is_assignable' => true,
        ]);

        try {
            app(SaveDraftCategoryTemplate::class)->create($version, [
                'parent_id' => $parent->id,
                'code' => 'child-category',
                'name' => 'Sous-catégorie',
                'slug' => 'child-category',
                'is_assignable' => true,
            ]);
            $this->fail('Une sous-catégorie ne peut pas dépendre d’une catégorie sélectionnable.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('parent_id', $exception->errors());
        }

        $this->assertSame(1, $version->categoryTemplates()->count());
    }

    private function makeDraftVersion(string $versionNumber = '1.0.0'): BusinessDomainVersion
    {
        $domain = BusinessDomain::query()->create([
            'code' => 'haircare',
            'name' => 'Haircare',
            'is_active' => true,
        ]);

        return $domain->versions()->create([
            'version' => $versionNumber,
        ]);
    }

    private function makePublishedVersion(): BusinessDomainVersion
    {
        $version = $this->makeDraftVersion();

        CategoryTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'code' => 'hair-products',
            'name' => 'Produits capillaires',
            'slug' => 'hair-products',
            'is_assignable' => true,
        ]);

        return app(PublishBusinessDomainVersion::class)->handle($version, false);
    }
}
