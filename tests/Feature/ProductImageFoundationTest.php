<?php

namespace Tests\Feature;

use App\Models\BusinessDomain;
use App\Models\BusinessDomainVersion;
use App\Models\CategoryTemplate;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\StoreCategory;
use App\Models\User;
use App\Services\BusinessDomains\PublishBusinessDomainVersion;
use App\Services\ProductImages\DeleteProductImage;
use App\Services\ProductImages\ReorderProductImages;
use App\Services\ProductImages\SetProductImagePrimary;
use App\Services\ProductImages\UploadProductImage;
use App\Services\Products\CreateProduct;
use App\Services\Stores\CreateStore;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class ProductImageFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_uploads_a_general_product_image_to_private_local_storage(): void
    {
        [$manager, $store, $category, $product] = $this->makeScenario();
        $file = $this->fakeImage('front-photo.png');

        $image = app(UploadProductImage::class)->handle(
            $manager,
            $product,
            $file,
            null,
            ['alt_text' => 'Face avant du paquet']
        );

        $this->assertDatabaseHas('product_images', [
            'id' => $image->id,
            'product_id' => $product->id,
            'product_variant_id' => null,
            'store_id' => $store->id,
            'disk' => 'local',
            'mime_type' => 'image/png',
            'is_primary' => true,
            'alt_text' => 'Face avant du paquet',
        ]);
        $this->assertSame(1, $image->width);
        $this->assertSame(1, $image->height);
        $this->assertGreaterThan(0, $image->size_bytes);
        Storage::disk('local')->assertExists($image->path);
        $this->assertStringStartsWith("stores/{$store->id}/products/{$product->id}/", $image->path);
    }

    public function test_uploads_an_image_for_a_variant_of_the_same_product(): void
    {
        [$manager, $store, $category, $product, $variant] = $this->makeScenario();
        $image = app(UploadProductImage::class)->handle(
            $manager,
            $product,
            $this->fakeImage('variant.jpg'),
            $variant
        );

        $this->assertSame($variant->id, $image->product_variant_id);
        $this->assertSame($product->id, $image->product_id);
        $this->assertTrue($image->is_primary);
        $this->assertSame($image->id, $variant->fresh()->primaryImage()->firstOrFail()->id);
        $this->assertNull($product->fresh()->primaryImage()->first(), 'Une image propre à une variante ne doit pas devenir l’image générale du produit.');
    }

    public function test_first_image_in_each_scope_becomes_primary_and_variant_primary_is_independent(): void
    {
        [$manager, $store, $category, $product, $variant] = $this->makeScenario();
        $service = app(UploadProductImage::class);

        $generalOne = $service->handle($manager, $product, $this->fakeImage('general-one.jpg'));
        $generalTwo = $service->handle($manager, $product, $this->fakeImage('general-two.jpg'));
        $variantOne = $service->handle($manager, $product, $this->fakeImage('variant-one.jpg'), $variant);

        $this->assertTrue($generalOne->is_primary);
        $this->assertFalse($generalTwo->is_primary);
        $this->assertTrue($variantOne->is_primary);
        $this->assertTrue($product->fresh()->primaryImage()->firstOrFail()->is_primary);
        $this->assertTrue($variant->fresh()->primaryImage()->firstOrFail()->is_primary);
    }

    public function test_variant_cover_falls_back_to_the_general_product_primary_image(): void
    {
        [$manager, $store, $category, $product, $variant] = $this->makeScenario();
        $general = app(UploadProductImage::class)->handle(
            $manager,
            $product,
            $this->fakeImage('general.png')
        );

        $this->assertSame($general->id, $variant->fresh()->coverImage()?->id);

        $variantImage = app(UploadProductImage::class)->handle(
            $manager,
            $product,
            $this->fakeImage('variant.png'),
            $variant
        );

        $this->assertSame($variantImage->id, $variant->fresh()->coverImage()?->id);
    }

    public function test_rejects_a_variant_that_belongs_to_another_product(): void
    {
        [$manager, $store, $category, $productA, $variantA, $productB, $variantB] = $this->makeScenario(withSecondProduct: true);

        $this->expectException(ValidationException::class);
        app(UploadProductImage::class)->handle(
            $manager,
            $productA,
            $this->fakeImage('wrong-variant.png'),
            $variantB
        );
    }

    public function test_rejects_an_image_for_a_product_from_another_store(): void
    {
        [$manager, $storeA] = $this->makeScenario();
        $otherManager = User::factory()->create();
        $storeB = $this->createSecondStore($storeA, $otherManager);
        $categoryB = $storeB->categories()->where('is_assignable', true)->firstOrFail();
        $productB = $this->createProduct($otherManager, $storeB, $categoryB, 'Produit autre boutique');

        $this->expectException(AuthorizationException::class);

        app(UploadProductImage::class)->handle(
            $manager,
            $productB,
            $this->fakeImage('other-store.png')
        );
    }

    public function test_rejects_unsupported_file_types(): void
    {
        [$manager, $store, $category, $product] = $this->makeScenario();

        $this->expectException(ValidationException::class);
        app(UploadProductImage::class)->handle(
            $manager,
            $product,
            UploadedFile::fake()->create('document.pdf', 20, 'application/pdf')
        );
    }

    public function test_rejects_images_larger_than_ten_mebibytes(): void
    {
        [$manager, $store, $category, $product] = $this->makeScenario();

        $this->expectException(ValidationException::class);
        app(UploadProductImage::class)->handle(
            $manager,
            $product,
            $this->fakeImage('too-large.png', (10241 * 1024) + 1)
        );
    }

    public function test_storage_path_is_generated_and_does_not_expose_the_original_filename(): void
    {
        [$manager, $store, $category, $product] = $this->makeScenario();
        $image = app(UploadProductImage::class)->handle(
            $manager,
            $product,
            $this->fakeImage('../../unsafe original name.png')
        );

        $this->assertSame('unsafe original name.png', $image->original_filename);
        $this->assertStringNotContainsString('unsafe', $image->path);
        $this->assertMatchesRegularExpression('/^[a-f0-9-]+\.png$/', basename($image->path));
    }

    public function test_setting_a_new_primary_image_switches_only_its_group(): void
    {
        [$manager, $store, $category, $product, $variant] = $this->makeScenario();
        $upload = app(UploadProductImage::class);

        $productImageA = $upload->handle($manager, $product, $this->fakeImage('product-a.png'));
        $productImageB = $upload->handle($manager, $product, $this->fakeImage('product-b.png'));
        $variantImage = $upload->handle($manager, $product, $this->fakeImage('variant.png'), $variant);

        app(SetProductImagePrimary::class)->handle($manager, $productImageB);

        $this->assertFalse($productImageA->fresh()->is_primary);
        $this->assertTrue($productImageB->fresh()->is_primary);
        $this->assertTrue($variantImage->fresh()->is_primary);
    }

    public function test_deleting_a_primary_image_promotes_the_next_image_in_its_group(): void
    {
        [$manager, $store, $category, $product] = $this->makeScenario();
        $upload = app(UploadProductImage::class);
        $first = $upload->handle($manager, $product, $this->fakeImage('first.jpg'));
        $second = $upload->handle($manager, $product, $this->fakeImage('second.jpg'));

        app(DeleteProductImage::class)->handle($manager, $first);

        $this->assertDatabaseMissing('product_images', ['id' => $first->id]);
        $this->assertTrue($second->fresh()->is_primary);
        Storage::disk('local')->assertMissing($first->path);
        Storage::disk('local')->assertExists($second->path);
    }

    public function test_reorders_all_images_in_one_scope_and_normalizes_positions(): void
    {
        [$manager, $store, $category, $product] = $this->makeScenario();
        $upload = app(UploadProductImage::class);
        $first = $upload->handle($manager, $product, $this->fakeImage('first.png'));
        $second = $upload->handle($manager, $product, $this->fakeImage('second.png'));
        $third = $upload->handle($manager, $product, $this->fakeImage('third.png'));

        $ordered = app(ReorderProductImages::class)->handle(
            $manager,
            $product,
            [$third->id, $first->id, $second->id]
        );

        $this->assertSame([$third->id, $first->id, $second->id], array_map(fn (ProductImage $item): int => (int) $item->id, $ordered));
        $this->assertSame([0, 1, 2], array_map(fn (ProductImage $item): int => (int) $item->sort_order, $ordered));
    }

    public function test_reorder_rejects_duplicate_or_foreign_image_ids(): void
    {
        [$manager, $store, $category, $productA, $variantA] = $this->makeScenario();
        $first = app(UploadProductImage::class)->handle($manager, $productA, $this->fakeImage('first.png'));
        $variantImage = app(UploadProductImage::class)->handle($manager, $productA, $this->fakeImage('variant.png'), $variantA);

        try {
            app(ReorderProductImages::class)->handle($manager, $productA, [$first->id, $first->id]);
            $this->fail('Les identifiants en double doivent être refusés.');
        } catch (ValidationException) {
            $this->assertDatabaseHas('product_images', ['id' => $first->id]);
        }

        $this->expectException(ValidationException::class);
        app(ReorderProductImages::class)->handle($manager, $productA, [$first->id, $variantImage->id]);
    }

    public function test_only_the_active_store_manager_can_manage_product_images(): void
    {
        [$manager, $store, $category, $product] = $this->makeScenario();
        $image = app(UploadProductImage::class)->handle($manager, $product, $this->fakeImage('owned.png'));
        $outsider = User::factory()->create();

        $this->expectException(AuthorizationException::class);
        app(SetProductImagePrimary::class)->handle($outsider, $image);
    }

    public function test_archived_products_do_not_accept_new_images(): void
    {
        [$manager, $store, $category, $product] = $this->makeScenario();
        DB::table('products')->where('id', $product->id)->update(['status' => Product::STATUS_ARCHIVED]);

        $this->expectException(AuthorizationException::class);
        app(UploadProductImage::class)->handle(
            $manager,
            $product->fresh(),
            $this->fakeImage('archived.png')
        );
    }

    public function test_database_rejects_variant_image_linked_to_a_different_product(): void
    {
        [$manager, $store, $category, $productA, $variantA, $productB, $variantB] = $this->makeScenario(withSecondProduct: true);

        $this->expectException(QueryException::class);
        DB::table('product_images')->insert($this->rawImageRow(
            $productA,
            $variantB->id,
            'stores/'.$store->id.'/products/'.$productA->id.'/wrong.png'
        ));
    }

    public function test_database_enforces_primary_uniqueness_per_product_and_variant_scope(): void
    {
        [$manager, $store, $category, $product, $variant] = $this->makeScenario();
        $first = app(UploadProductImage::class)->handle($manager, $product, $this->fakeImage('first.jpg'));

        $this->expectException(QueryException::class);
        DB::table('product_images')->insert($this->rawImageRow(
            $product,
            null,
            'stores/'.$store->id.'/products/'.$product->id.'/raw-second.jpg',
            true
        ));
    }

    public function test_database_rejects_invalid_dimensions_and_unsupported_mime_type(): void
    {
        [$manager, $store, $category, $product] = $this->makeScenario();

        $this->expectException(QueryException::class);
        DB::table('product_images')->insert($this->rawImageRow(
            $product,
            null,
            'stores/'.$store->id.'/products/'.$product->id.'/bad-size.jpg',
            false,
            ['width' => 100, 'height' => null]
        ));
    }

    public function test_database_rejects_unsupported_mime_type(): void
    {
        [$manager, $store, $category, $product] = $this->makeScenario();

        $this->expectException(QueryException::class);
        DB::table('product_images')->insert($this->rawImageRow(
            $product,
            null,
            'stores/'.$store->id.'/products/'.$product->id.'/bad-mime.gif',
            false,
            ['mime_type' => 'image/gif']
        ));
    }

    public function test_database_rejects_negative_image_sort_order(): void
    {
        [$manager, $store, $category, $product] = $this->makeScenario();

        $this->expectException(QueryException::class);
        DB::table('product_images')->insert($this->rawImageRow(
            $product,
            null,
            'stores/'.$store->id.'/products/'.$product->id.'/negative-order.png',
            false,
            ['sort_order' => -1]
        ));
    }

    public function test_database_rejects_an_image_store_context_that_does_not_match_its_product(): void
    {
        [, $storeA, , $productA] = $this->makeScenario();
        $otherManager = User::factory()->create();
        $storeB = $this->createSecondStore($storeA, $otherManager);

        $this->expectException(QueryException::class);
        DB::table('product_images')->insert($this->rawImageRow(
            $productA,
            null,
            'stores/'.$storeA->id.'/products/'.$productA->id.'/wrong-store.png',
            false,
            ['store_id' => $storeB->id]
        ));
    }

    public function test_upload_compensates_by_removing_the_file_when_database_persistence_fails(): void
    {
        [$manager, $store, $category, $product] = $this->makeScenario();
        $eventName = 'eloquent.creating: '.ProductImage::class;
        Event::listen($eventName, static function (): void {
            throw new RuntimeException('Simulated persistence failure.');
        });

        try {
            try {
                app(UploadProductImage::class)->handle(
                    $manager,
                    $product,
                    $this->fakeImage('will-rollback.png')
                );
                $this->fail('Une erreur de persistance simulée devait remonter.');
            } catch (RuntimeException $exception) {
                $this->assertSame('Simulated persistence failure.', $exception->getMessage());
                $this->assertSame([], Storage::disk('local')->allFiles());
                $this->assertDatabaseCount('product_images', 0);
            }
        } finally {
            Event::forget($eventName);
        }
    }

    private function fakeImage(string $name = 'test-image.png', int $sizeBytes = 68): UploadedFile
    {
        // A valid 1x1 PNG keeps the test suite independent from the GD extension.
        $content = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jNVsAAAAASUVORK5CYII=',
            true
        );

        if (! is_string($content)) {
            throw new RuntimeException('The embedded PNG test fixture is invalid.');
        }

        if ($sizeBytes > strlen($content)) {
            $content = str_pad($content, $sizeBytes, "\0");
        }

        return UploadedFile::fake()->createWithContent($name, $content);
    }

    /** @return array{0: User, 1: Store, 2: StoreCategory, 3: Product, 4: ProductVariant, 5?: Product, 6?: ProductVariant} */
    private function makeScenario(bool $withSecondProduct = false): array
    {
        [$manager, $version] = $this->makeDomainFixture();
        $store = app(CreateStore::class)->handle($manager, [
            'business_domain_version_id' => $version->id,
            'name' => 'Boutique médias',
            'slug' => 'media-store-'.strtolower(bin2hex(random_bytes(4))),
        ]);
        $category = $store->categories()->where('is_assignable', true)->firstOrFail();
        $product = $this->createProduct($manager, $store, $category, 'Produit média A');
        $variant = $product->variants()->firstOrFail();

        if ($withSecondProduct) {
            $second = $this->createProduct($manager, $store, $category, 'Produit média B');
            $secondVariant = $second->variants()->firstOrFail();

            return [$manager, $store, $category, $product, $variant, $second, $secondVariant];
        }

        return [$manager, $store, $category, $product, $variant];
    }

    private function createSecondStore(Store $originalStore, User $manager): Store
    {
        return app(CreateStore::class)->handle($manager, [
            'business_domain_version_id' => $originalStore->business_domain_version_id,
            'name' => 'Deuxième boutique média',
            'slug' => 'media-store-'.strtolower(bin2hex(random_bytes(4))),
        ]);
    }

    private function createProduct(User $manager, Store $store, StoreCategory $category, string $name): Product
    {
        return app(CreateProduct::class)->handle($manager, $store, [
            'store_category_id' => $category->id,
            'name' => $name,
            'variants' => [['price' => 8500]],
        ]);
    }

    /** @return array{0: User, 1: BusinessDomainVersion} */
    private function makeDomainFixture(): array
    {
        $suffix = strtolower(bin2hex(random_bytes(4)));
        $manager = User::factory()->create();
        $domain = BusinessDomain::query()->create([
            'code' => 'image-domain-'.$suffix,
            'name' => 'Domaine images '.$suffix,
            'is_active' => true,
        ]);
        $version = BusinessDomainVersion::query()->create([
            'business_domain_id' => $domain->id,
            'version' => '1.0.0',
            'status' => BusinessDomainVersion::STATUS_DRAFT,
            'is_default_for_new_stores' => false,
        ]);
        $root = CategoryTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'parent_id' => null,
            'code' => 'hair-family',
            'name' => 'Famille capillaire',
            'slug' => 'famille-capillaire',
            'sort_order' => 1,
            'is_assignable' => false,
            'is_active' => true,
        ]);
        CategoryTemplate::query()->create([
            'business_domain_version_id' => $version->id,
            'parent_id' => $root->id,
            'code' => 'hair-category',
            'name' => 'Produits capillaires',
            'slug' => 'produits-capillaires',
            'sort_order' => 1,
            'is_assignable' => true,
            'is_active' => true,
        ]);

        $version = app(PublishBusinessDomainVersion::class)->handle($version, true);

        return [$manager, $version];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function rawImageRow(
        Product $product,
        ?int $variantId,
        string $path,
        bool $primary = false,
        array $overrides = []
    ): array {
        return array_merge([
            'product_id' => $product->id,
            'product_variant_id' => $variantId,
            'store_id' => $product->store_id,
            'business_domain_version_id' => $product->business_domain_version_id,
            'disk' => 'local',
            'path' => $path,
            'original_filename' => 'raw-test.png',
            'mime_type' => 'image/png',
            'size_bytes' => 100,
            'width' => null,
            'height' => null,
            'alt_text' => null,
            'sort_order' => 0,
            'is_primary' => $primary,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides);
    }
}
