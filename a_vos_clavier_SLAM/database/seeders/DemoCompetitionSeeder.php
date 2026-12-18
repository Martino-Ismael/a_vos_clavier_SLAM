<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class DemoCompetitionSeeder extends Seeder
{
    private const JOUEURS_PAR_EQUIPE = 5;

    private const NOMBRE_ROUNDS = 3;

    public function run(): void
    {
        $tournoiId = DB::table('equipes')->value('tournoi_id');

        if ($tournoiId === null) {
            throw new RuntimeException('Les équipes doivent être créées avant les données de démonstration.');
        }

        $equipes = DB::table('equipes')
            ->where('tournoi_id', $tournoiId)
            ->pluck('id');

        if ($equipes->count() < 2) {
            throw new RuntimeException('Au moins deux équipes sont nécessaires pour créer des matchs.');
        }

        $faker = fake('fr_FR');
        $now = now();

        foreach ($equipes as $equipeId) {
            $joueurs = [];

            for ($index = 0; $index < self::JOUEURS_PAR_EQUIPE; $index++) {
                $joueurs[] = [
                    'id' => (string) Str::uuid(),
                    'equipe_id' => $equipeId,
                    'tagname' => $faker->unique()->userName(),
                    'url_avatar' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('joueurs')->insert($joueurs);
        }

        $numeroRoundInitial = (int) DB::table('rounds')
            ->where('tournoi_id', $tournoiId)
            ->max('numero_round');

        for ($numeroRound = $numeroRoundInitial + 1; $numeroRound <= $numeroRoundInitial + self::NOMBRE_ROUNDS; $numeroRound++) {
            $roundId = (string) Str::uuid();

            DB::table('rounds')->insert([
                'id' => $roundId,
                'tournoi_id' => $tournoiId,
                'numero_round' => $numeroRound,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($equipes->shuffle()->values()->chunk(2) as $index => $equipesDuMatch) {
                if ($equipesDuMatch->count() !== 2) {
                    continue;
                }

                $matchId = (string) Str::uuid();

                DB::table('matchs')->insert([
                    'id' => $matchId,
                    'round_id' => $roundId,
                    'numero_match' => $index + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $participations = [];

                foreach ($equipesDuMatch as $equipeId) {
                    $participations[] = [
                        'match_id' => $matchId,
                        'equipe_id' => $equipeId,
                        'score' => $faker->numberBetween(0, 13),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                DB::table('equipe_match')->insert($participations);
            }
        }
    }
}
