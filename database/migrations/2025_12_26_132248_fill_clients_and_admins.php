<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\User;
use App\Models\Client;
use App\Models\Admin;

return new class extends Migration {
    public function up(): void
    {
        // La synchronisation des profils est gérée uniquement par le seeder.
    }

    public function down(): void
    {
        // Aucun changement de schéma à annuler pour cette migration historique.
    }
};
