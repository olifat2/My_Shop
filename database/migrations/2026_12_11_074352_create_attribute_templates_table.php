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
        Schema::create('attribute_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_domain_version_id')
                ->constrained('business_domain_versions')
                ->restrictOnDelete();
            $table->string('code', 80);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('data_type', 30);
            $table->string('unit_code', 20)->nullable();
            $table->jsonb('options')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->unique(
                ['business_domain_version_id', 'code'],
                'attribute_templates_version_code_unique'
            );
            $table->unique(
                ['id', 'business_domain_version_id'],
                'attribute_templates_id_version_unique'
            );
            $table->index(
                ['business_domain_version_id', 'is_active'],
                'attribute_templates_version_active_index'
            );
        });

        DB::statement(<<<'SQL'
            ALTER TABLE attribute_templates
            ADD CONSTRAINT attribute_templates_data_type_check
            CHECK (data_type IN (
                'text', 'integer', 'decimal', 'boolean',
                'single_select', 'multi_select', 'measurement'
            ))
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE attribute_templates
            ADD CONSTRAINT attribute_templates_unit_check
            CHECK (
                (data_type = 'measurement' AND unit_code IS NOT NULL AND BTRIM(unit_code) <> '')
                OR
                (data_type <> 'measurement' AND unit_code IS NULL)
            )
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE attribute_templates
            ADD CONSTRAINT attribute_templates_options_check
            CHECK (
                CASE
                    WHEN data_type IN ('single_select', 'multi_select') THEN
                        options IS NOT NULL
                        AND jsonb_typeof(options) = 'array'
                        AND jsonb_array_length(options) > 0
                    ELSE
                        options IS NULL
                END
            )
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attribute_templates');
    }
};
