<?php

namespace Database\Seeders;

use Database\Factories\testFactory;
use Faker\Factory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class testSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Factory::create('fr_FR');
        $equipes = testFactory::new()->count(12)->create();

        foreach ($equipes as $index => $equipe) {
            $type = $index === 11 ? 'militaire' : 'lycee';
            $nom = $type === 'lycee'
                ? 'Lycée ' . $faker->lastName()
                : 'Unité militaire ' . $faker->lastName();

            DB::table('etablissements')->insert([
                'id' => (string) Str::uuid(),
                'equipe_id' => $equipe->id,
                'nom' => $nom,
                'type' => $type,
                'ville' => $faker->city(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
