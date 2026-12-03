<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(StatutCommandeSeeder::class);

        $adminEmail = env('ADMIN_EMAIL');
        $adminPassword = env('ADMIN_PASSWORD');

        if (! $adminEmail || ! $adminPassword) {
            $this->command?->warn('ADMIN_EMAIL et ADMIN_PASSWORD sont requis pour créer l’administrateur.');

            return;
        }

        $admin = User::updateOrCreate(
            ['email' => $adminEmail],
            [
                'firstname' => env('ADMIN_FIRSTNAME', 'Administrateur'),
                'lastname' => env('ADMIN_LASTNAME', 'MyShop'),
                'password' => $adminPassword,
                'phone' => null,
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        Admin::updateOrCreate(['user_id' => $admin->id]);

    }
}
