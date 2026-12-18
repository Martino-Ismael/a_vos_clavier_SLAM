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
        $jeu = DB::table('jeux')
            ->orderByDesc('created_at')
            ->firstOrFail(['id', 'titre']);

        DB::table('tournois')->insert([
            'id' => (string) Str::uuid(),
            'jeu_id' => $jeu->id,
            'nom' => 'Tournoi '.$jeu->titre,
            'actif' => true,
            'date_debut' => '2026-04-07',
            'date_fin' => '2026-04-07',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
