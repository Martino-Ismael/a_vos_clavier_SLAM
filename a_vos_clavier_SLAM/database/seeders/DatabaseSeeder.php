<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            JeuSeeder::class,
            TournoiSeeder::class,
            EquipeSeeder::class,
            DemoCompetitionSeeder::class,
        ]);
    }
}
