<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('variant_attribute_values', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_variant_id');
            $table->unsignedBigInteger('store_id');
            $table->unsignedBigInteger('business_domain_version_id');
            $table->unsignedBigInteger('attribute_template_id');
            $table->text('value_text')->nullable();
            $table->bigInteger('value_integer')->nullable();
            $table->decimal('value_decimal', 18, 4)->nullable();
            $table->boolean('value_boolean')->nullable();
            $table->jsonb('value_jsonb')->nullable();
            $table->timestampsTz();

            $table->unique(
                ['product_variant_id', 'attribute_template_id'],
                'uq_variant_attribute_values_variant_attribute'
            );

            $table->foreign(
                ['product_variant_id', 'store_id', 'business_domain_version_id'],
                'fk_variant_attribute_values_variant_context'
            )->references(['id', 'store_id', 'business_domain_version_id'])
                ->on('product_variants')
                ->restrictOnDelete();

            $table->foreign(
                ['attribute_template_id', 'business_domain_version_id'],
                'fk_variant_attribute_values_attribute_version'
            )->references(['id', 'business_domain_version_id'])
                ->on('attribute_templates')
                ->restrictOnDelete();

            $table->index(
                ['store_id', 'attribute_template_id'],
                'idx_variant_attribute_values_store_attribute'
            );
            $table->index(
                'attribute_template_id',
                'idx_variant_attribute_values_attribute'
            );
        });

        DB::statement(<<<'SQL'
            ALTER TABLE variant_attribute_values
            ADD CONSTRAINT chk_variant_attribute_values_one_value
            CHECK (num_nonnulls(
                value_text,
                value_integer,
                value_decimal,
                value_boolean,
                value_jsonb
            ) = 1)
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE variant_attribute_values
            ADD CONSTRAINT chk_variant_attribute_values_json_array
            CHECK (
                value_jsonb IS NULL OR
                CASE
                    WHEN jsonb_typeof(value_jsonb) = 'array'
                    THEN jsonb_array_length(value_jsonb) > 0
                    ELSE FALSE
                END
            )
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('variant_attribute_values');
    }
};
