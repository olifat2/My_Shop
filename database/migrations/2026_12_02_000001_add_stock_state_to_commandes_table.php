<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->boolean('stock_released')->default(false)->after('total');
            $table->unsignedInteger('stock_state_version')->default(0)->after('stock_released');
        });

        $cancelledStatusIds = DB::table('statut_commandes')
            ->where('nom', 'annulee')
            ->pluck('id');

        if ($cancelledStatusIds->isNotEmpty()) {
            DB::table('commandes')
                ->whereIn('statut_id', $cancelledStatusIds)
                ->update([
                    'stock_released' => true,
                    'stock_state_version' => 1,
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->dropColumn(['stock_released', 'stock_state_version']);
        });
    }
};
