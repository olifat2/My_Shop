<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // La synchronisation des profils est gérée uniquement par le seeder.
    }

    public function down(): void
    {
        // Aucun changement de schéma à annuler pour cette migration historique.
    }
};
