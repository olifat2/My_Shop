<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('category_attribute_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_domain_version_id')
                ->constrained('business_domain_versions')
                ->restrictOnDelete();
            $table->unsignedBigInteger('category_template_id');
            $table->unsignedBigInteger('attribute_template_id');
            $table->string('value_scope', 20);
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestampsTz();

            $table->unique(
                ['category_template_id', 'attribute_template_id'],
                'category_attribute_templates_category_attribute_unique'
            );
            $table->unique(
                ['id', 'business_domain_version_id'],
                'category_attribute_templates_id_version_unique'
            );

            // Both composite foreign keys include the version id. This prevents
            // linking a category from one domain version to an attribute from another.
            $table->foreign(
                ['category_template_id', 'business_domain_version_id'],
                'category_attribute_templates_category_version_fk'
            )->references(['id', 'business_domain_version_id'])
                ->on('category_templates')
                ->restrictOnDelete();

            $table->foreign(
                ['attribute_template_id', 'business_domain_version_id'],
                'category_attribute_templates_attribute_version_fk'
            )->references(['id', 'business_domain_version_id'])
                ->on('attribute_templates')
                ->restrictOnDelete();

            $table->index(
                ['category_template_id', 'sort_order'],
                'category_attribute_templates_category_order_index'
            );
            $table->index(
                ['attribute_template_id'],
                'category_attribute_templates_attribute_index'
            );
        });

        DB::statement(<<<'SQL'
            ALTER TABLE category_attribute_templates
            ADD CONSTRAINT category_attribute_templates_value_scope_check
            CHECK (value_scope IN ('product', 'variant'))
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('category_attribute_templates');
    }
};
