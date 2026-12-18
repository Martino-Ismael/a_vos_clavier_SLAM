<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class JeuSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $jeuId = (string) Str::uuid();
        $titre = fake()->unique()->words(2, true);

        DB::table('jeux')->insert([
            'id' => $jeuId,
            'titre' => $titre,
            'url_image' => 'images/jeux/'.Str::slug($titre).'.png',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Évènements qui rapportent des points (exemples du cahier des charges)
        $evenements = [
            ['Match gagné', 3],
            ['Match nul', 1],
            ['Match perdu', 0],
            ['Ace', 1], // 5 éliminations dans un même round (équivalent du pentakill)
        ];

        foreach ($evenements as [$libelle, $points]) {
            DB::table('evenements')->insert([
                'id' => (string) Str::uuid(),
                'jeu_id' => $jeuId,
                'libelle' => $libelle,
                'points' => $points,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
