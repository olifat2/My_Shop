<?php

namespace Database\Seeders;

use App\Models\StatutCommande;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class StatutCommandeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        foreach (['en_attente', 'payee', 'annulee', 'livree'] as $status) {
            StatutCommande::updateOrCreate(['nom' => $status]);
        }
    }
}
