<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_categories', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('store_id');
            $table->unsignedBigInteger('business_domain_version_id');
            $table->unsignedBigInteger('category_template_id')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('code', 60);
            $table->string('name', 150);
            $table->string('slug', 160);
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_assignable')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->unique(['id', 'store_id'], 'uq_store_categories_id_store');
            $table->unique(['store_id', 'code'], 'uq_store_categories_store_code');
            $table->unique(['store_id', 'slug'], 'uq_store_categories_store_slug');
            $table->unique(
                ['store_id', 'category_template_id'],
                'uq_store_categories_store_template'
            );

            // The repeated domain version is deliberate: it proves that the
            // store and source category template belong to the same version.
            $table->foreign(
                ['store_id', 'business_domain_version_id'],
                'fk_store_categories_store_version'
            )->references(['id', 'business_domain_version_id'])
                ->on('stores')
                ->restrictOnDelete();

            $table->foreign(
                ['category_template_id', 'business_domain_version_id'],
                'fk_store_categories_template_version'
            )->references(['id', 'business_domain_version_id'])
                ->on('category_templates')
                ->restrictOnDelete();

            $table->foreign(
                ['parent_id', 'store_id'],
                'fk_store_categories_parent_store'
            )->references(['id', 'store_id'])
                ->on('store_categories')
                ->restrictOnDelete();

            $table->index(
                ['store_id', 'parent_id', 'sort_order'],
                'idx_store_categories_tree'
            );
            $table->index(
                ['store_id', 'is_active', 'is_assignable'],
                'idx_store_categories_product_picker'
            );
        });

        DB::statement(<<<'SQL'
            ALTER TABLE store_categories
            ADD CONSTRAINT chk_store_categories_parent_not_self
            CHECK (parent_id IS NULL OR parent_id <> id)
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE store_categories
            ADD CONSTRAINT chk_store_categories_sort_order
            CHECK (sort_order >= 0)
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('store_categories');
    }
};
