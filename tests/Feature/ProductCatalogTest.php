<?php

namespace Tests\Feature;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\BusinessDomains\PublishBusinessDomainVersion;
use App\Services\Products\CreateProduct;
use App\Services\Stores\CreateStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_manager_can_view_only_products_from_the_active_store(): void
    {
        [$manager, $store, $category] = $this->makeScenario();
        $this->createProduct($manager, $store, $category->id, 'Produit de cette boutique');

        $otherStore = app(CreateStore::class)->handle($manager, [
            'business_domain_version_id' => $store->business_domain_version_id,
            'name' => 'Autre boutique',
            'slug' => 'other-'.strtolower(bin2hex(random_bytes(4))),
        ]);
        $otherCategory = $otherStore->categories()->where('is_assignable', true)->firstOrFail();
        $this->createProduct($manager, $otherStore, $otherCategory->id, 'Produit autre boutique');

        $this->actingAs($manager)
            ->withSession(['active_store_id' => $store->id])
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Produit de cette boutique')
            ->assertDontSee('Produit autre boutique')
            ->assertSee('Catalogue');
    }

    public function test_manager_can_search_products_by_name_brand_or_variant_sku(): void
    {
        [$manager, $store, $category] = $this->makeScenario();
        $this->createProduct($manager, $store, $category->id, 'Sérum quotidien', 'Marque-Recherche', 'SKU-LOOKUP-77');

        $this->actingAs($manager)
            ->withSession(['active_store_id' => $store->id])
            ->get(route('products.index', ['search' => 'quotidien']))
            ->assertOk()
            ->assertSee('Sérum quotidien');

        $this->actingAs($manager)
            ->withSession(['active_store_id' => $store->id])
            ->get(route('products.index', ['search' => 'sku-lookup-77']))
            ->assertOk()
            ->assertSee('Sérum quotidien');

        $this->actingAs($manager)
            ->withSession(['active_store_id' => $store->id])
            ->get(route('products.index', ['search' => 'marque-recherche']))
            ->assertOk()
            ->assertSee('Sérum quotidien');
    }

    public function test_manager_can_filter_catalogue_by_category_and_status(): void
    {
        [$manager, $store, $category, $secondCategory] = $this->makeScenario(withSecondCategory: true);
        $draft = $this->createProduct($manager, $store, $category->id, 'Produit brouillon ciblé');
        $active = $this->createProduct($manager, $store, $secondCategory->id, 'Produit actif autre catégorie');
        $archived = $this->createProduct($manager, $store, $category->id, 'Produit archivé');

        DB::table('products')->where('id', $active->id)->update(['status' => Product::STATUS_ACTIVE]);
        DB::table('products')->where('id', $archived->id)->update(['status' => Product::STATUS_ARCHIVED]);

        $this->actingAs($manager)
            ->withSession(['active_store_id' => $store->id])
            ->get(route('products.index', [
                'category' => $category->id,
                'status' => Product::STATUS_DRAFT,
            ]))
            ->assertOk()
            ->assertSee('Produit brouillon ciblé')
            ->assertDontSee('Produit actif autre catégorie')
            ->assertDontSee('Produit archivé');
    }

    public function test_manager_cannot_filter_by_a_category_from_another_store(): void
    {
        [$manager, $store] = $this->makeScenario();
        $otherStore = app(CreateStore::class)->handle($manager, [
            'business_domain_version_id' => $store->business_domain_version_id,
            'name' => 'Boutique externe',
            'slug' => 'external-'.strtolower(bin2hex(random_bytes(4))),
        ]);
        $foreignCategory = $otherStore->categories()->where('is_assignable', true)->firstOrFail();

        $this->actingAs($manager)
            ->withSession(['active_store_id' => $store->id])
            ->from(route('products.index'))
            ->get(route('products.index', ['category' => $foreignCategory->id]))
            ->assertRedirect(route('products.index'))
            ->assertSessionHasErrors('category');
    }

    public function test_guest_cannot_open_the_product_catalogue(): void
    {
        $this->get(route('products.index'))->assertRedirect(route('login'));
    }

    private function createProduct(User $manager, Store $store, int $categoryId, string $name, ?string $brand = null, ?string $sku = null): Product
    {
        return app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $categoryId,
            'name' => $name,
            'brand' => $brand,
            'variants' => [[
                'sku' => $sku,
                'price' => 2500,
            ]],
        ]);
    }

    private function makeScenario(bool $withSecondCategory = false): array
    {
        $suffix = strtolower(bin2hex(random_bytes(4)));
        $manager = User::factory()->create();
        $domain = BusinessDomain::query()->create([
            'code' => 'catalogue-'.$suffix,
            'name' => 'Domaine catalogue',
            'is_active' => true,
        ]);
        $version = BusinessDomainVersion::query()->create([
            'business_domain_id' => $domain->id,
            'version' => '1.0.0',
        ]);
        $firstTemplate = $version->categoryTemplates()->create([
            'code' => 'catalogue-products',
            'name' => 'Produits',
            'slug' => 'catalogue-products',
            'is_assignable' => true,
            'is_active' => true,
        ]);

        $secondTemplate = null;
        if ($withSecondCategory) {
            $secondTemplate = $version->categoryTemplates()->create([
                'code' => 'catalogue-accessories',
                'name' => 'Accessoires',
                'slug' => 'catalogue-accessories',
                'is_assignable' => true,
                'is_active' => true,
                'sort_order' => 2,
            ]);
        }

        $version = app(PublishBusinessDomainVersion::class)->handle($version, true);
        $store = app(CreateStore::class)->handle($manager, [
            'business_domain_version_id' => $version->id,
            'name' => 'Boutique catalogue',
            'slug' => 'catalogue-store-'.$suffix,
        ]);

        $firstCategory = $store->categories()->where('category_template_id', $firstTemplate->id)->firstOrFail();
        $secondCategory = $secondTemplate === null
            ? null
            : $store->categories()->where('category_template_id', $secondTemplate->id)->firstOrFail();

        return [$manager, $store, $firstCategory, $secondCategory];
    }
}
