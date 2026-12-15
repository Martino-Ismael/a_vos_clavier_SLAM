<?php

namespace App\Http\Controllers;

use App\Http\Resources\MatchResource;
use App\Http\Resources\RoundResource;
use App\Models\Rencontre;
use App\Models\Round;
use App\Models\Tournoi;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Cahier des charges, partie C.7 « Gestion des matchs et des rounds
 * (sous-ensemble de Tournoi) » : la partie matchs.
 *
 * Le modèle s'appelle Rencontre, car « Match » est un mot réservé de PHP 8.
 * Le cahier ne prévoit pas de modification d'un match, sauf son score
 * (« Update match points »).
 */
class MatchController extends Controller
{
    /**
     * List matches for a tournament : pour chaque match, ID, IDs des équipes
     * qui s'affrontent et leurs scores respectifs.
     */
    public function listMatchesForTournament(Tournoi $tournoi): AnonymousResourceCollection
    {
        $matchs = $tournoi->matchs()
            ->with('equipes')
            ->orderBy('rounds.numero_round')
            ->orderBy('matchs.numero_match')
            ->get();

        return MatchResource::collection($matchs);
    }

    /**
     * Get a match in a tournament : les détails du match.
     */
    public function getMatchInTournament(Tournoi $tournoi, Rencontre $match): MatchResource
    {
        abort_unless($match->round->tournoi_id === $tournoi->id, 404);

        return new MatchResource($match->load('equipes'));
    }

    /**
     * Create a match in a round : entrée = id du match, numéro du match et
     * liste des équipes. Sortie = le round mis à jour avec la liste des matchs.
     */
    public function createMatchInRound(Request $request, Round $round): JsonResponse
    {
        $donnees = $request->validate($this->reglesMatch($round));

        DB::transaction(fn () => $this->creerMatch($round, $donnees));

        return $this->roundAvecMatchs($round)->response()->setStatusCode(201);
    }

    /**
     * Create matches in a round : entrée = un tableau JSON « matchs » avec,
     * pour chaque match, l'id, le numéro et la liste des équipes.
     * Sortie = le round mis à jour avec la liste des matchs.
     */
    public function createMatchesInRound(Request $request, Round $round): JsonResponse
    {
        $regles = ['matchs' => ['required', 'array', 'min:1']];

        foreach ($this->reglesMatch($round) as $champ => $reglesDuChamp) {
            $regles['matchs.*.'.$champ] = $reglesDuChamp;
        }

        // Deux matchs du même lot ne peuvent pas avoir le même id ni le même numéro
        $regles['matchs.*.id'][] = 'distinct';
        $regles['matchs.*.numero_match'][] = 'distinct';

        $donnees = $request->validate($regles);

        // Tout ou rien : si un match échoue, aucun n'est créé
        DB::transaction(function () use ($round, $donnees): void {
            foreach ($donnees['matchs'] as $match) {
                $this->creerMatch($round, $match);
            }
        });

        return $this->roundAvecMatchs($round)->response()->setStatusCode(201);
    }

    /**
     * Delete a match in a round : supprime le match.
     * Sortie = le round mis à jour avec la liste des matchs.
     */
    public function deleteMatchInRound(Round $round, Rencontre $match): RoundResource
    {
        abort_unless($match->round_id === $round->id, 404);

        $match->delete();

        return $this->roundAvecMatchs($round);
    }

    /**
     * Update match points : enregistre le nouveau score d'une équipe dans un
     * match. Entrée = id du tournoi, id du match, id de l'équipe et nouveau
     * score. Sortie = un message de succès.
     */
    public function updateMatchPoints(Request $request, Tournoi $tournoi, Rencontre $match): JsonResponse
    {
        abort_unless($match->round->tournoi_id === $tournoi->id, 404);

        $donnees = $request->validate([
            // L'équipe doit participer à ce match
            'equipe_id' => [
                'required',
                'uuid',
                Rule::exists('equipe_match', 'equipe_id')->where('match_id', $match->id),
            ],
            'score' => ['required', 'integer', 'min:0'],
        ]);

        $match->equipes()->updateExistingPivot($donnees['equipe_id'], ['score' => $donnees['score']]);

        return response()->json(['message' => 'Le score a été mis à jour.']);
    }

    /**
     * Règles de validation d'un match : un id, un numéro unique dans le round
     * et au moins deux équipes différentes, inscrites au tournoi du round.
     *
     * @return array<string, array<int, mixed>>
     */
    private function reglesMatch(Round $round): array
    {
        return [
            'id' => ['required', 'uuid', 'unique:matchs,id'],
            'numero_match' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('matchs', 'numero_match')->where('round_id', $round->id),
            ],
            'equipes' => [
                'required',
                'array',
                'min:2',
                // Une équipe ne peut pas s'affronter elle-même
                function (string $attribut, mixed $equipes, Closure $echec): void {
                    if (collect($equipes)->duplicates()->isNotEmpty()) {
                        $echec('Une équipe ne peut apparaître qu\'une fois dans un match.');
                    }
                },
            ],
            'equipes.*' => [
                'uuid',
                // Une équipe n'existe pas en dehors de son tournoi
                Rule::exists('equipes', 'id')->where('tournoi_id', $round->tournoi_id),
            ],
        ];
    }

    /**
     * @param  array{id: string, numero_match: int, equipes: array<int, string>}  $donnees
     */
    private function creerMatch(Round $round, array $donnees): void
    {
        $match = $round->matchs()->create([
            'id' => $donnees['id'],
            'numero_match' => $donnees['numero_match'],
        ]);

        // Chaque équipe commence le match avec un score de 0
        $match->equipes()->attach($donnees['equipes']);
    }

    private function roundAvecMatchs(Round $round): RoundResource
    {
        return new RoundResource($round->load('matchs'));
    }
}
