<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variant_components', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_variant_id');
            $table->unsignedBigInteger('store_id');
            $table->unsignedBigInteger('business_domain_version_id');
            $table->string('component_label', 150);
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('measure_value', 18, 4)->nullable();
            $table->string('measure_unit_code', 20)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->text('notes')->nullable();
            $table->timestampsTz();

            $table->foreign(
                ['product_variant_id', 'store_id', 'business_domain_version_id'],
                'fk_product_variant_components_variant_context'
            )->references(['id', 'store_id', 'business_domain_version_id'])
                ->on('product_variants')
                ->restrictOnDelete();

            $table->index(
                ['product_variant_id', 'sort_order', 'id'],
                'idx_product_variant_components_variant_order'
            );
        });

        DB::statement(<<<'SQL'
            ALTER TABLE product_variant_components
            ADD CONSTRAINT chk_product_variant_components_label_not_blank
            CHECK (BTRIM(component_label) <> '')
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE product_variant_components
            ADD CONSTRAINT chk_product_variant_components_quantity_positive
            CHECK (quantity > 0)
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE product_variant_components
            ADD CONSTRAINT chk_product_variant_components_sort_order
            CHECK (sort_order >= 0)
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE product_variant_components
            ADD CONSTRAINT chk_product_variant_components_measure_pair
            CHECK (
                (measure_value IS NULL AND measure_unit_code IS NULL)
                OR
                (
                    measure_value IS NOT NULL
                    AND measure_value > 0
                    AND measure_unit_code IS NOT NULL
                    AND BTRIM(measure_unit_code) <> ''
                )
            )
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variant_components');
    }
};
