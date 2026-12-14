<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Données de DÉMONSTRATION : un tournoi déjà commencé, pour voir les pages
 * des scores, du bracket et de l'administration avec des données.
 *
 * Elles ne sont PAS lancées par DatabaseSeeder : au départ du vrai tournoi,
 * aucun match n'est joué et les joueurs s'inscrivent eux-mêmes (EquipeSeeder).
 * À lancer à la main, après les autres seeders :
 *
 *     php artisan db:seed --class=DonneesDemoSeeder
 *
 * Contenu : 5 joueurs par équipe, 4 rounds (12 équipes en élimination
 * directe : les équipes 9 à 12 sont exemptées du premier round), 11 matchs,
 * des scores et les points de tournoi des matchs gagnés (3 points).
 */
class DonneesDemoSeeder extends Seeder
{
    private const TAGNAMES = [
        'Kestrel', 'NovaByte', 'Rafale', 'Mistral', 'Orion',
        'Pixelfox', 'Tempête', 'Zéphyr', 'Corsaire', 'Falcon',
        'Sentinelle', 'Bastion', 'Viper', 'Écho', 'Harfang',
        'Lynx', 'Sirocco', 'Albatros', 'Comète', 'Spectre',
        'Cobalt', 'Nebula', 'Fenrir', 'Hydra', 'Polaris',
        'Tornado', 'Givre', 'Brasier', 'Onyx', 'Saphir',
        'Titan', 'Phénix', 'Kraken', 'Draco', 'Vortex',
        'Raptor', 'Jaguar', 'Mustang', 'Condor', 'Puma',
        'Atlas', 'Zénith', 'Nadir', 'Quasar', 'Pulsar',
        'Blizzard', 'Typhon', 'Cyclone', 'Éclair', 'Orage',
        'Ombre', 'Lumen', 'Cristal', 'Basalte', 'Granit',
        'Volt', 'Néon', 'Laser', 'Radar', 'Sonar',
    ];

    // Les 12 équipes d'EquipeSeeder, dans l'ordre du tableau
    private const EQUIPES = [
        "Lycée Aliénor d'Aquitaine",
        'Lycée de la Venise Verte',
        'Lycée Merleau-Ponty',
        'Cité scolaire Jamot-Jaurès',
        'Lycée Suzanne Valadon',
        'Lycée Elie Vinet',
        'Lycée Alfred Kastler',
        'Lycée Gustave Eiffel',
        'Lycée Grand Air',
        'LPO Claude Nougaro',
        'Lycée Marie Curie',
        'MGT E-SPORT',
    ];

    // Par round : la liste de ses matchs ; un match = [[n° d'équipe, score], [n° d'équipe, score]],
    // ou [] si ses équipes ne sont pas encore connues
    private const ROUNDS = [
        1 => [[[1, 13], [2, 9]], [[3, 11], [4, 13]], [[5, 13], [6, 7]], [[7, 13], [8, 10]]],
        2 => [[[1, 13], [9, 8]], [[4, 6], [10, 9]], [[5, 0], [11, 0]], [[7, 0], [12, 0]]],
        3 => [[], []],
        4 => [[]],
    ];

    // Points de tournoi des matchs déjà gagnés (3 points par victoire)
    private const POINTS = [1 => 6, 4 => 3, 5 => 3, 7 => 3];

    public function run(): void
    {
        $tournoiId = DB::table('tournois')->value('id');

        if (! $tournoiId) {
            $this->command?->error("Aucun tournoi : lancer d'abord php artisan db:seed.");

            return;
        }

        if (DB::table('rounds')->where('tournoi_id', $tournoiId)->exists()) {
            $this->command?->warn('Le tournoi a déjà des rounds : données de démonstration non ajoutées.');

            return;
        }

        // n° d'équipe (1 à 12) => id
        $equipes = [];
        foreach (self::EQUIPES as $i => $nom) {
            $equipes[$i + 1] = DB::table('equipes')->where('tournoi_id', $tournoiId)->where('nom', $nom)->value('id');
        }

        if (in_array(null, $equipes, true)) {
            $this->command?->error("Les 12 équipes d'EquipeSeeder sont introuvables : lancer d'abord php artisan db:seed.");

            return;
        }

        $now = now();

        DB::transaction(function () use ($tournoiId, $equipes, $now): void {
            // 5 joueurs par équipe
            foreach ($equipes as $numero => $equipeId) {
                foreach (array_slice(self::TAGNAMES, ($numero - 1) * 5, 5) as $tagname) {
                    DB::table('joueurs')->insert([
                        'id' => (string) Str::uuid(),
                        'equipe_id' => $equipeId,
                        'tagname' => $tagname,
                        'url_avatar' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            // Rounds, matchs et scores
            foreach (self::ROUNDS as $numeroRound => $matchs) {
                $roundId = (string) Str::uuid();
                DB::table('rounds')->insert([
                    'id' => $roundId,
                    'tournoi_id' => $tournoiId,
                    'numero_round' => $numeroRound,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                foreach ($matchs as $index => $participants) {
                    $matchId = (string) Str::uuid();
                    DB::table('matchs')->insert([
                        'id' => $matchId,
                        'round_id' => $roundId,
                        'numero_match' => $index + 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    foreach ($participants as [$numeroEquipe, $score]) {
                        DB::table('equipe_match')->insert([
                            'match_id' => $matchId,
                            'equipe_id' => $equipes[$numeroEquipe],
                            'score' => $score,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }
            }

            // Points de tournoi
            foreach (self::POINTS as $numeroEquipe => $points) {
                DB::table('equipes')->where('id', $equipes[$numeroEquipe])->update(['points_tournoi' => $points]);
            }
        });

        $this->command?->info('Données de démonstration ajoutées : 60 joueurs, 4 rounds, 11 matchs.');
    }
}
