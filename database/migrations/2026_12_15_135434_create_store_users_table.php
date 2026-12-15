<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_users', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')
                ->constrained('stores')
                ->restrictOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('role', 30);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->unique(['store_id', 'user_id'], 'uq_store_users_store_user');
            $table->index(['user_id', 'is_active'], 'idx_store_users_user_active');
            $table->index(
                ['store_id', 'is_active', 'role'],
                'idx_store_users_store_active_role'
            );
        });

        DB::statement(<<<'SQL'
            ALTER TABLE store_users
            ADD CONSTRAINT chk_store_users_role
            CHECK (role IN ('manager'))
        SQL);

        DB::statement(<<<'SQL'
            CREATE UNIQUE INDEX uq_store_users_one_active_manager
            ON store_users (store_id)
            WHERE role = 'manager' AND is_active = TRUE
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('store_users');
    }
};
