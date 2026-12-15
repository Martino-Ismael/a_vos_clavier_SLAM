<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EquipeSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $tournoiId = DB::table('tournois')->value('id');

        // 11 lycées participants (BTS) + 1 équipe militaire.
        // Aucun match n'est joué : toutes les équipes démarrent à 0 point de tournoi.
        // Les noms d'équipe reprennent le nom de l'établissement : à remplacer si les équipes ont un nom propre.
        // Pas de joueurs : leurs noms ne sont connus qu'à l'inscription (équipes de 5 joueurs, ajoutés via l'API).
        $equipes = [
            [
                'nom' => "Lycée Aliénor d'Aquitaine",
                'points' => 0,
                'etablissement' => ["Lycée Aliénor d'Aquitaine", 'lycee', "Poitiers"],
            ],
            [
                'nom' => "Lycée de la Venise Verte",
                'points' => 0,
                'etablissement' => ["Lycée de la Venise Verte", 'lycee', "Niort"],
            ],
            [
                'nom' => "Lycée Merleau-Ponty",
                'points' => 0,
                'etablissement' => ["Lycée Merleau-Ponty", 'lycee', "Rochefort"],
            ],
            [
                'nom' => "Cité scolaire Jamot-Jaurès",
                'points' => 0,
                'etablissement' => ["Cité scolaire Jamot-Jaurès", 'lycee', "Aubusson"],
            ],
            [
                'nom' => "Lycée Suzanne Valadon",
                'points' => 0,
                'etablissement' => ["Lycée Suzanne Valadon", 'lycee', "Limoges"],
            ],
            [
                'nom' => "Lycée Elie Vinet",
                'points' => 0,
                'etablissement' => ["Lycée Elie Vinet", 'lycee', "Barbezieux"],
            ],
            [
                'nom' => "Lycée Alfred Kastler",
                'points' => 0,
                'etablissement' => ["Lycée Alfred Kastler", 'lycee', "Bordeaux"],
            ],
            [
                'nom' => "Lycée Gustave Eiffel",
                'points' => 0,
                'etablissement' => ["Lycée Gustave Eiffel", 'lycee', "Bordeaux"],
            ],
            [
                'nom' => "Lycée Grand Air",
                'points' => 0,
                'etablissement' => ["Lycée Grand Air", 'lycee', "Arcachon"],
            ],
            [
                'nom' => "LPO Claude Nougaro",
                'points' => 0,
                'etablissement' => ["LPO Claude Nougaro", 'lycee', "Monteils"],
            ],
            [
                'nom' => "Lycée Marie Curie",
                'points' => 0,
                'etablissement' => ["Lycée Marie Curie", 'lycee', "Tarbes"],
            ],
            [
                'nom' => "MGT E-SPORT",
                'points' => 0,
                'etablissement' => ["Unité militaire", 'militaire', "Bordeaux"],
            ],
        ];

        foreach ($equipes as $e) {
            $equipeId = (string) Str::uuid();

            DB::table('equipes')->insert([
                'id' => $equipeId,
                'tournoi_id' => $tournoiId,
                'nom' => $e['nom'],
                'url_image' => 'images/equipes/' . Str::slug($e['nom']) . '.png',
                'points_tournoi' => $e['points'],
                'inscription' => 'validee', // équipes du tournoi : inscription déjà validée
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // REPRESENTER : la clé equipe_id est dans etablissements (MCD tel que dessiné).
            [$nomEtab, $type, $ville] = $e['etablissement'];
            DB::table('etablissements')->insert([
                'id' => (string) Str::uuid(),
                'equipe_id' => $equipeId,
                'nom' => $nomEtab,
                'type' => $type,
                'ville' => $ville,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
