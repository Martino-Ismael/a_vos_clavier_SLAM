<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Compte administrateur de démonstration (mêmes identifiants que docs/authentification-api.md).
     * À remplacer par un vrai compte en production (php artisan app:make-admin <email>).
     */
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@exemple.test'],
            [
                'name' => 'Admin',
                'password' => 'Secret123!',
            ],
        );

        $admin->assignRole('administrateur'); 
    }
}