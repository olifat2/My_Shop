<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // An image's optional variant must be proven to belong to the same
        // product, store and domain version. The existing composite unique
        // key on product_variants does not include product_id, so add this
        // candidate key without modifying the original migration.
        DB::statement(<<<'SQL'
            ALTER TABLE product_variants
            ADD CONSTRAINT uq_pv_id_product_store_version
            UNIQUE (id, product_id, store_id, business_domain_version_id)
        SQL);

        Schema::create('product_images', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('product_variant_id')->nullable();
            $table->unsignedBigInteger('store_id');
            $table->unsignedBigInteger('business_domain_version_id');
            $table->string('disk', 50)->default('local');
            $table->string('path', 1024);
            $table->string('original_filename', 255)->nullable();
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('alt_text', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->timestampsTz();

            $table->foreign(
                ['product_id', 'store_id', 'business_domain_version_id'],
                'fk_product_images_product_context'
            )->references(['id', 'store_id', 'business_domain_version_id'])
                ->on('products')
                ->restrictOnDelete();

            $table->foreign(
                ['product_variant_id', 'product_id', 'store_id', 'business_domain_version_id'],
                'fk_product_images_variant_context'
            )->references(['id', 'product_id', 'store_id', 'business_domain_version_id'])
                ->on('product_variants')
                ->restrictOnDelete();

            $table->unique(['disk', 'path'], 'uq_product_images_disk_path');
            $table->index(
                ['product_id', 'product_variant_id', 'sort_order', 'id'],
                'idx_product_images_product_scope_order'
            );
            $table->index(
                ['store_id', 'product_id'],
                'idx_product_images_store_product'
            );
            $table->index(
                ['product_variant_id', 'sort_order', 'id'],
                'idx_product_images_variant_order'
            );
        });

        DB::statement(<<<'SQL'
            ALTER TABLE product_images
            ADD CONSTRAINT chk_product_images_disk_not_blank
            CHECK (BTRIM(disk) <> '')
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE product_images
            ADD CONSTRAINT chk_product_images_path_not_blank
            CHECK (BTRIM(path) <> '')
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE product_images
            ADD CONSTRAINT chk_product_images_size_positive
            CHECK (size_bytes > 0)
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE product_images
            ADD CONSTRAINT chk_product_images_sort_order_nonnegative
            CHECK (sort_order >= 0)
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE product_images
            ADD CONSTRAINT chk_product_images_mime_type
            CHECK (mime_type IN ('image/jpeg', 'image/png', 'image/webp'))
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE product_images
            ADD CONSTRAINT chk_product_images_dimensions
            CHECK (
                (width IS NULL AND height IS NULL)
                OR
                (width IS NOT NULL AND height IS NOT NULL AND width > 0 AND height > 0)
            )
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE product_images
            ADD CONSTRAINT chk_product_images_alt_text_not_blank
            CHECK (alt_text IS NULL OR BTRIM(alt_text) <> '')
        SQL);

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX uq_product_images_one_product_primary
            ON product_images (product_id)
            WHERE product_variant_id IS NULL AND is_primary = TRUE
        SQL);

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX uq_product_images_one_variant_primary
            ON product_images (product_variant_id)
            WHERE product_variant_id IS NOT NULL AND is_primary = TRUE
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');

        DB::statement(<<<'SQL'
            ALTER TABLE product_variants
            DROP CONSTRAINT IF EXISTS uq_pv_id_product_store_version
        SQL);
    }
};
