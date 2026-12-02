<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('sku')->nullable()->unique()->after('id');
            $table->decimal('prix_achat', 10, 2)->default(0)->after('poids');
            $table->integer('stock_minimum')->default(0)->after('prix_unitaire');
            $table->boolean('actif')->default(true)->after('stock_minimum');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['sku']);
            $table->dropColumn(['sku', 'prix_achat', 'stock_minimum', 'actif']);
        });
    }
};
