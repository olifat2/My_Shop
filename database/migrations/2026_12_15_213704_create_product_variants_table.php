<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('store_id');
            $table->unsignedBigInteger('business_domain_version_id');
            $table->string('sku', 100)->nullable();
            $table->string('label', 150)->nullable();
            $table->decimal('price', 14, 2);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->unique(
                ['id', 'store_id', 'business_domain_version_id'],
                'uq_product_variants_id_store_domain_version'
            );

            $table->foreign(
                ['product_id', 'store_id', 'business_domain_version_id'],
                'fk_product_variants_product_store_domain_version'
            )->references(['id', 'store_id', 'business_domain_version_id'])
                ->on('products')
                ->restrictOnDelete();

            $table->index(
                ['product_id', 'is_active'],
                'idx_product_variants_product_active'
            );
        });

        DB::statement(<<<'SQL'
            ALTER TABLE product_variants
            ADD CONSTRAINT chk_product_variants_price_positive
            CHECK (price > 0)
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE product_variants
            ADD CONSTRAINT chk_product_variants_sku_not_blank
            CHECK (sku IS NULL OR BTRIM(sku) <> '')
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE product_variants
            ADD CONSTRAINT chk_product_variants_label_not_blank
            CHECK (label IS NULL OR BTRIM(label) <> '')
        SQL);

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX uq_product_variants_one_default
            ON product_variants (product_id)
            WHERE is_default = TRUE
        SQL);

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX uq_product_variants_store_sku_ci
            ON product_variants (store_id, UPPER(BTRIM(sku)))
            WHERE sku IS NOT NULL
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
