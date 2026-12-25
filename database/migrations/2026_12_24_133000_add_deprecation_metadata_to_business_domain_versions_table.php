<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_domain_versions', function (Blueprint $table): void {
            $table->text('deprecation_reason')->nullable();
            $table->timestampTz('deprecated_at')->nullable();
        });

        // Preserve any versions deprecated before reason/timestamp tracking existed.
        DB::table('business_domain_versions')
            ->where('status', 'deprecated')
            ->update([
                'deprecation_reason' => 'Motif non renseigné (dépréciation antérieure à cette fonctionnalité).',
                'deprecated_at' => DB::raw('COALESCE(published_at, updated_at, created_at, CURRENT_TIMESTAMP)'),
            ]);

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(<<<'SQL'
                ALTER TABLE business_domain_versions
                ADD CONSTRAINT business_domain_versions_deprecation_metadata_check
                CHECK (
                    (
                        status = 'deprecated'
                        AND deprecated_at IS NOT NULL
                        AND deprecation_reason IS NOT NULL
                        AND BTRIM(deprecation_reason) <> ''
                    )
                    OR
                    (
                        status <> 'deprecated'
                        AND deprecated_at IS NULL
                        AND deprecation_reason IS NULL
                    )
                )
            SQL);
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(<<<'SQL'
                ALTER TABLE business_domain_versions
                DROP CONSTRAINT IF EXISTS business_domain_versions_deprecation_metadata_check
            SQL);
        }

        Schema::table('business_domain_versions', function (Blueprint $table): void {
            $table->dropColumn(['deprecation_reason', 'deprecated_at']);
        });
    }
};
