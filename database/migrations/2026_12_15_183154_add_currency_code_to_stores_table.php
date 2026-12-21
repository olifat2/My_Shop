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
        Schema::table('stores', function (Blueprint $table) {
            $table->string('currency_code', 3)->default('XOF')->after('name');
        });

        DB::statement("
        ALTER TABLE stores
        ADD CONSTRAINT chk_stores_currency_code_format
        CHECK (currency_code ~ '^[A-Z]{3}$')
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('
        ALTER TABLE stores
        DROP CONSTRAINT IF EXISTS chk_stores_currency_code_format
        ');

        Schema::table('stores', function (Blueprint $table): void {
            $table->dropColumn('currency_code');
        });
    }
};
