<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('store_id');
            $table->unsignedBigInteger('business_domain_version_id');
            $table->unsignedBigInteger('store_category_id');
            $table->string('name', 200);
            $table->string('brand', 150)->nullable();
            $table->text('description')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestampsTz();

            $table->unique(
                ['id', 'store_id', 'business_domain_version_id'],
                'uq_products_id_store_domain_version'
            );

            $table->foreign(
                ['store_id', 'business_domain_version_id'],
                'fk_products_store_domain_version'
            )->references(['id', 'business_domain_version_id'])
                ->on('stores')
                ->restrictOnDelete();

            $table->foreign(
                ['store_category_id', 'store_id'],
                'fk_products_category_store'
            )->references(['id', 'store_id'])
                ->on('store_categories')
                ->restrictOnDelete();

            $table->index(
                ['store_id', 'status', 'created_at'],
                'idx_products_store_status_created'
            );
            
            $table->index(
                ['store_id', 'store_category_id', 'status'],
                'idx_products_store_category_status'
            );
        });

        DB::statement(<<<'SQL'
            ALTER TABLE products
            ADD CONSTRAINT chk_products_status
            CHECK (status IN ('draft', 'active', 'archived'))
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE products
            ADD CONSTRAINT chk_products_name_not_blank
            CHECK (BTRIM(name) <> '')
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
