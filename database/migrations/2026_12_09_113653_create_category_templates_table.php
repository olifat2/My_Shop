<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_domain_version_id')
                ->constrained('business_domain_versions')
                ->restrictOnDelete();
            $table->foreignId('parent_id')->nullable();
            $table->string('code', 60);
            $table->string('name', 150);
            $table->string('slug', 160);
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_assignable')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->unique(
                ['business_domain_version_id', 'code'],
                'category_templates_version_code_unique'
            );
            $table->unique(
                ['business_domain_version_id', 'slug'],
                'category_templates_version_slug_unique'
            );
            // A composite unique key is required as the target of the self-FK below.
            $table->unique(
                ['id', 'business_domain_version_id'],
                'category_templates_id_version_unique'
            );
            $table->foreign(
                ['parent_id', 'business_domain_version_id'],
                'category_templates_parent_same_version_fk'
            )->references(['id', 'business_domain_version_id'])
                ->on('category_templates')
                ->restrictOnDelete();

            $table->index(
                ['business_domain_version_id', 'parent_id', 'sort_order'],
                'category_templates_tree_order_index'
            );
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(<<<'SQL'
                ALTER TABLE category_templates
                ADD CONSTRAINT category_templates_not_own_parent_check
                CHECK (parent_id IS NULL OR parent_id <> id)
            SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('category_templates');
    }
};
