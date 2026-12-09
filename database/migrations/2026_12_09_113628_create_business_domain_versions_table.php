<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('business_domain_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_domain_id')
                ->constrained('business_domains')
                ->restrictOnDelete();
            $table->string('version', 30);
            $table->string('status', 20)->default('draft');
            $table->boolean('is_default_for_new_stores')->default(false);
            $table->text('release_notes')->nullable();
            $table->timestampTz('published_at')->nullable();
            $table->timestampsTz();

            $table->unique(
                ['business_domain_id', 'version'],
                'business_domain_versions_domain_version_unique'
            );
        });

        // PostgreSQL-specific CHECK constraints are the final integrity layer.
        // SQLite remains usable for fast, portable feature tests.
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(<<<'SQL'
                ALTER TABLE business_domain_versions
                ADD CONSTRAINT business_domain_versions_status_check
                CHECK (status IN ('draft', 'published', 'deprecated'))
            SQL);

            DB::statement(<<<'SQL'
                ALTER TABLE business_domain_versions
                ADD CONSTRAINT business_domain_versions_publication_check
                CHECK (
                    (status = 'draft' AND published_at IS NULL)
                    OR
                    (status IN ('published', 'deprecated') AND published_at IS NOT NULL)
                )
            SQL);

            DB::statement(<<<'SQL'
                ALTER TABLE business_domain_versions
                ADD CONSTRAINT business_domain_versions_default_published_check
                CHECK (NOT is_default_for_new_stores OR status = 'published')
            SQL);
        }

        // PostgreSQL and SQLite both support partial unique indexes.
        if (in_array(DB::connection()->getDriverName(), ['pgsql', 'sqlite'], true)) {
            DB::statement(<<<'SQL'
                CREATE UNIQUE INDEX business_domain_versions_one_default_per_domain
                ON business_domain_versions (business_domain_id)
                WHERE is_default_for_new_stores
            SQL);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('business_domain_versions');
    }
};
