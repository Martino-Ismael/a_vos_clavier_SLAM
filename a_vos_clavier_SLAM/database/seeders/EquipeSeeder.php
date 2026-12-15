<?php

namespace Database\Seeders;

use App\Models\Equipe;
use Faker\Factory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EquipeSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $faker = Factory::create('fr_FR');
        $equipes = Equipe::factory()->count(12)->create();

        foreach ($equipes as $index => $equipe) {
            $type = $index === 11 ? 'militaire' : 'lycee';
            $nomEtablissement = $type === 'lycee'
                ? 'Lycée ' . $faker->lastName()
                : 'Unité militaire ' . $faker->lastName();

            DB::table('etablissements')->insert([
                'id' => (string) Str::uuid(),
                'equipe_id' => $equipe->id,
                'nom' => $nomEtablissement,
                'type' => $type,
                'ville' => $faker->city(),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
