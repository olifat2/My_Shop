<?php

namespace Tests\Feature;

use App\Models\AttributeTemplate;
use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryAttributeTemplate;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Store;
use App\Models\User;
use App\Services\BusinessDomains\PublishBusinessDomainVersion;
use App\Services\Products\CreateProduct;
use App\Services\Stores\CreateStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductDetailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_manager_can_view_product_details_with_attributes_variants_and_images(): void
    {
        [$manager, $store, $category, $product] = $this->makeScenario();
        Storage::fake('local');
        $generalImage = $this->createImage($product, null, true, 'general.png');
        $variant = $product->variants()->firstOrFail();
        $variantImage = $this->createImage($product, (int) $variant->id, true, 'variant.png');

        $this->actingAs($manager)
            ->withSession(['active_store_id' => $store->id])
            ->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('T-shirt coton')
            ->assertSee('Atelier textile')
            ->assertSee('Matière')
            ->assertSee('Coton')
            ->assertSee('Taille')
            ->assertSee('M')
            ->assertSee('4 500')
            ->assertSee(route('products.images.show', ['product' => $product->id, 'image' => $generalImage->id]), false)
            ->assertSee(route('products.images.show', ['product' => $product->id, 'image' => $variantImage->id]), false);
    }

    public function test_manager_cannot_view_a_product_from_another_store(): void
    {
        [$manager, $store, $category] = $this->makeScenario();
        $otherStore = app(CreateStore::class)->handle($manager, [
            'business_domain_version_id' => $store->business_domain_version_id,
            'name' => 'Autre boutique',
            'slug' => 'other-' . strtolower(bin2hex(random_bytes(4))),
        ]);
        $otherCategory = $otherStore->categories()->where('is_assignable', true)->firstOrFail();
        $otherProduct = app(CreateProduct::class)->handle($manager, $otherStore, [
            'store_category_id' => $otherCategory->id,
            'name' => 'Produit autre boutique',
            'variants' => [['price' => 1200]],
        ]);

        $this->actingAs($manager)
            ->withSession(['active_store_id' => $store->id])
            ->get(route('products.show', $otherProduct))
            ->assertNotFound();
    }

    public function test_catalogue_displays_a_link_to_each_product_detail_page(): void
    {
        [$manager, $store, $category, $product] = $this->makeScenario();

        $this->actingAs($manager)
            ->withSession(['active_store_id' => $store->id])
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee(route('products.show', $product), false);
    }

    public function test_guest_cannot_view_product_details(): void
    {
        [,,, $product] = $this->makeScenario();

        $this->get(route('products.show', $product))
            ->assertRedirect(route('login'));
    }

    public function test_manager_can_receive_a_private_product_image(): void
    {
        [$manager, $store, $category, $product] = $this->makeScenario();
        Storage::fake('local');
        $image = $this->createImage($product, null, true, 'private.png');

        $response = $this->actingAs($manager)
            ->withSession(['active_store_id' => $store->id])
            ->get(route('products.images.show', ['product' => $product->id, 'image' => $image->id]));

        $response->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $cacheControlDirectives = array_map(
            static fn(string $directive): string => strtolower(trim($directive)),
            explode(',', (string) $response->headers->get('Cache-Control'))
        );

        $this->assertEqualsCanonicalizing(
            ['private', 'no-store', 'max-age=0'],
            $cacheControlDirectives
        );

        $this->assertSame('private-image-content', $response->streamedContent());
    }

    public function test_manager_cannot_receive_an_image_for_a_product_outside_the_active_store(): void
    {
        [$manager, $store, $category, $product] = $this->makeScenario();
        $otherStore = app(CreateStore::class)->handle($manager, [
            'business_domain_version_id' => $store->business_domain_version_id,
            'name' => 'Boutique image externe',
            'slug' => 'external-image-' . strtolower(bin2hex(random_bytes(4))),
        ]);
        $otherCategory = $otherStore->categories()->where('is_assignable', true)->firstOrFail();
        $otherProduct = app(CreateProduct::class)->handle($manager, $otherStore, [
            'store_category_id' => $otherCategory->id,
            'name' => 'Produit avec image externe',
            'variants' => [['price' => 1000]],
        ]);
        Storage::fake('local');
        $image = $this->createImage($otherProduct, null, true, 'outside.png');

        $this->actingAs($manager)
            ->withSession(['active_store_id' => $store->id])
            ->get(route('products.images.show', ['product' => $otherProduct->id, 'image' => $image->id]))
            ->assertNotFound();
    }

    public function test_manager_can_activate_a_valid_draft_product(): void
    {
        [$manager, $store, $category, $product] = $this->makeScenario();

        $this->actingAs($manager)
            ->withSession(['active_store_id' => $store->id])
            ->patch(route('products.status.update', $product), ['status' => Product::STATUS_ACTIVE])
            ->assertRedirect(route('products.show', $product))
            ->assertSessionHas('status', 'Le produit a été activé.');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'status' => Product::STATUS_ACTIVE,
        ]);
    }

    public function test_manager_can_archive_a_draft_product_and_archived_product_cannot_be_reactivated(): void
    {
        [$manager, $store, $category, $product] = $this->makeScenario();

        $this->actingAs($manager)
            ->withSession(['active_store_id' => $store->id])
            ->patch(route('products.status.update', $product), ['status' => Product::STATUS_ARCHIVED])
            ->assertRedirect(route('products.show', $product));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'status' => Product::STATUS_ARCHIVED,
        ]);

        $this->actingAs($manager)
            ->withSession(['active_store_id' => $store->id])
            ->from(route('products.show', $product))
            ->patch(route('products.status.update', $product), ['status' => Product::STATUS_ACTIVE])
            ->assertRedirect(route('products.show', $product))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'status' => Product::STATUS_ARCHIVED,
        ]);
    }

    private function createImage(Product $product, ?int $variantId, bool $primary, string $filename): ProductImage
    {
        $path = sprintf('stores/%d/products/%d/%s', $product->store_id, $product->id, $filename);
        Storage::disk('local')->put($path, 'private-image-content');

        return ProductImage::query()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variantId,
            'store_id' => $product->store_id,
            'business_domain_version_id' => $product->business_domain_version_id,
            'disk' => 'local',
            'path' => $path,
            'original_filename' => $filename,
            'mime_type' => 'image/png',
            'size_bytes' => strlen('private-image-content'),
            'width' => null,
            'height' => null,
            'sort_order' => 0,
            'is_primary' => $primary,
        ]);
    }

    /** @return array{0: User, 1: Store, 2: \App\Models\StoreCategory, 3: Product} */
    private function makeScenario(): array
    {
        $suffix = strtolower(bin2hex(random_bytes(4)));
        $manager = User::factory()->create();
        $domain = BusinessDomain::query()->create([
            'code' => 'details-' . $suffix,
            'name' => 'Domaine détails',
            'is_active' => true,
        ]);
        $version = BusinessDomainVersion::query()->create([
            'business_domain_id' => $domain->id,
            'version' => '1.0.0',
        ]);
        $categoryTemplate = $version->categoryTemplates()->create([
            'code' => 'textile-products',
            'name' => 'Textiles',
            'slug' => 'textiles',
            'is_assignable' => true,
            'is_active' => true,
        ]);

        $material = AttributeTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'code' => 'material',
            'name' => 'Matière',
            'data_type' => AttributeTemplate::TYPE_TEXT,
            'is_active' => true,
        ]);
        CategoryAttributeTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'category_template_id' => $categoryTemplate->id,
            'attribute_template_id' => $material->id,
            'value_scope' => CategoryAttributeTemplate::SCOPE_PRODUCT,
            'is_required' => false,
            'sort_order' => 1,
        ]);

        $size = AttributeTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'code' => 'size',
            'name' => 'Taille',
            'data_type' => AttributeTemplate::TYPE_TEXT,
            'is_active' => true,
        ]);
        CategoryAttributeTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'category_template_id' => $categoryTemplate->id,
            'attribute_template_id' => $size->id,
            'value_scope' => CategoryAttributeTemplate::SCOPE_VARIANT,
            'is_required' => false,
            'sort_order' => 2,
        ]);

        $version = app(PublishBusinessDomainVersion::class)->handle($version, true);
        $store = app(CreateStore::class)->handle($manager, [
            'business_domain_version_id' => $version->id,
            'name' => 'Boutique détails',
            'slug' => 'details-store-' . $suffix,
        ]);
        $category = $store->categories()->where('category_template_id', $categoryTemplate->id)->firstOrFail();
        $product = app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => 'T-shirt coton',
            'brand' => 'Atelier textile',
            'description' => 'T-shirt doux en coton.',
            'attributes' => ['material' => 'Coton'],
            'variants' => [[
                'sku' => 'TSHIRT-M',
                'label' => 'Taille M',
                'price' => 4500,
                'attributes' => ['size' => 'M'],
            ]],
        ]);

        return [$manager, $store, $category, $product];
    }
}
