<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TournoiSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        DB::table('tournois')->insert([
            'id' => (string) Str::uuid(),
            'jeu_id' => DB::table('jeux')->where('titre', 'Counter-Strike 2')->value('id'),
            'nom' => 'Tournoi Counter-Strike 2',
            'actif' => true,
            'date_debut' => '2026-04-07',
            'date_fin' => '2026-04-07',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
