<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(StatutCommandeSeeder::class);

        $admin = User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL') ?: 'admin@myshop.local'],
            [
                'firstname' => env('ADMIN_FIRSTNAME', 'Administrateur'),
                'lastname' => env('ADMIN_LASTNAME', 'MyShop'),
                'password' => env('ADMIN_PASSWORD') ?: 'AdminMyShop2026!',
                'phone' => null,
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        Admin::updateOrCreate(['user_id' => $admin->id]);

        $client = User::updateOrCreate(
            ['email' => 'client@myshop.local'],
            [
                'firstname' => 'Client',
                'lastname' => 'Démo',
                'password' => 'ClientMyShop2026!',
                'phone' => null,
                'role' => 'client',
                'email_verified_at' => now(),
            ]
        );

        Client::updateOrCreate(['user_id' => $client->id]);
    }
}
