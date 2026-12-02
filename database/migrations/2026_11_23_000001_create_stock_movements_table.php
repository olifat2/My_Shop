<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30);
            $table->integer('quantity');
            $table->string('reason')->nullable();
            $table->string('reference')->nullable()->index();
            $table->timestamps();
        });

        foreach (DB::table('stocks')->get(['product_id', 'quantite', 'created_at']) as $stock) {
            if ((int) $stock->quantite > 0) {
                DB::table('stock_movements')->insert([
                    'product_id' => $stock->product_id,
                    'user_id' => null,
                    'type' => 'initial',
                    'quantity' => (int) $stock->quantite,
                    'reason' => 'Migration du stock existant',
                    'reference' => null,
                    'created_at' => $stock->created_at ?? now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
