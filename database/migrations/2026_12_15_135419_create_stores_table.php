<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_domain_version_id')
                ->constrained('business_domain_versions')
                ->restrictOnDelete();
            $table->string('name', 150);
            $table->string('slug', 160);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->unique('slug', 'uq_stores_slug');
            $table->unique(
                ['id', 'business_domain_version_id'],
                'uq_stores_id_domain_version'
            );
            $table->index(
                'business_domain_version_id',
                'idx_stores_domain_version'
            );
            $table->index('is_active', 'idx_stores_is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stores');
    }
};
