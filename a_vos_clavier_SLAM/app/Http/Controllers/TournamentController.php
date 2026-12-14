<?php

namespace App\Http\Controllers;

use App\Models\Equipe;
use App\Models\Rencontre;
use App\Models\Round;
use App\Models\Tournoi;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

/**
 * Scores et bracket en direct (routes 4 et 5 de routes/web.php).
 *
 * Les méthodes « page » renvoient seulement la vue : elle se remplit en
 * JavaScript (resources/js/tournoi) en appelant toutes les 5 secondes les
 * méthodes « …Json ». Consultation libre. Format des réponses : docs/vues.md.
 *
 * Un seul tournoi (décision de l'équipe) : le tournoi actif, sinon le premier.
 */
class TournamentController extends Controller
{
    // ---------------------------------------------------------------------
    // Pages
    // ---------------------------------------------------------------------

    /**
     * Route 4 : scores et classement du tournoi.
     */
    public function scoresTournoi(): View
    {
        return view('tournoi.scores');
    }

    /**
     * Route 4 : scores des matchs d'un round.
     */
    public function scoresRound(Round $round): View
    {
        return view('tournoi.scores', ['round' => $round]);
    }

    /**
     * Route 4 : score d'un match.
     */
    public function scoresMatch(Rencontre $match): View
    {
        return view('tournoi.scores', ['match' => $match]);
    }

    /**
     * Route 5 : bracket du tournoi.
     */
    public function bracket(): View
    {
        return view('tournoi.bracket');
    }

    // ---------------------------------------------------------------------
    // Données JSON
    // ---------------------------------------------------------------------

    /**
     * Le tournoi, ses équipes avec leurs points (classement) et ses rounds,
     * chacun avec ses matchs et les scores des équipes.
     */
    public function scoresTournoiJson(): JsonResponse
    {
        $tournoi = $this->tournoiAffiche()->load(['jeu', 'equipes', 'rounds.matchs.equipes']);

        return response()->json([
            'tournoi' => $this->infosTournoi($tournoi),
            'equipes' => $tournoi->equipes->map(fn (Equipe $equipe) => [
                'id' => $equipe->id,
                'nom' => $equipe->nom,
                'url_image' => $equipe->url_image,
                'points_tournoi' => (int) $equipe->points_tournoi,
            ]),
            'rounds' => $tournoi->rounds->map(fn (Round $round) => $this->roundAvecMatchs($round)),
        ]);
    }

    /**
     * Le bracket a besoin des mêmes données que les scores du tournoi.
     */
    public function bracketJson(): JsonResponse
    {
        return $this->scoresTournoiJson();
    }

    /**
     * Un round avec ses matchs. « nombre_rounds » permet d'afficher son nom
     * (le dernier round est la finale, l'avant-dernier les demi-finales…).
     */
    public function scoresRoundJson(Round $round): JsonResponse
    {
        $round->load(['tournoi.jeu', 'matchs.equipes']);

        return response()->json([
            'tournoi' => $this->infosTournoi($round->tournoi),
            'nombre_rounds' => $round->tournoi->rounds()->count(),
            'round' => $this->roundAvecMatchs($round),
        ]);
    }

    /**
     * Un match, avec le round auquel il appartient.
     */
    public function scoresMatchJson(Rencontre $match): JsonResponse
    {
        $match->load(['round.tournoi.jeu', 'equipes']);
        $round = $match->round;

        return response()->json([
            'tournoi' => $this->infosTournoi($round->tournoi),
            'nombre_rounds' => $round->tournoi->rounds()->count(),
            'round' => [
                'id' => $round->id,
                'numero_round' => $round->numero_round,
            ],
            'match' => $this->matchAvecScores($match),
        ]);
    }

    // ---------------------------------------------------------------------
    // Outils
    // ---------------------------------------------------------------------

    /**
     * Le tournoi affiché : l'actif, sinon le plus ancien. 404 s'il n'y en a aucun.
     */
    private function tournoiAffiche(): Tournoi
    {
        return Tournoi::query()->orderByDesc('actif')->oldest()->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function infosTournoi(Tournoi $tournoi): array
    {
        return [
            'id' => $tournoi->id,
            'nom' => $tournoi->nom,
            'date_debut' => $tournoi->date_debut?->toDateString(),
            'date_fin' => $tournoi->date_fin?->toDateString(),
            'actif' => $tournoi->actif,
            'jeu' => [
                'id' => $tournoi->jeu->id,
                'titre' => $tournoi->jeu->titre,
                'url_image' => $tournoi->jeu->url_image,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function roundAvecMatchs(Round $round): array
    {
        return [
            'id' => $round->id,
            'numero_round' => $round->numero_round,
            'matchs' => $round->matchs->map(fn (Rencontre $match) => $this->matchAvecScores($match))->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function matchAvecScores(Rencontre $match): array
    {
        return [
            'id' => $match->id,
            'numero_match' => $match->numero_match,
            'equipes' => $match->equipes->map(fn (Equipe $equipe) => [
                'id' => $equipe->id,
                'nom' => $equipe->nom,
                'url_image' => $equipe->url_image,
                'score' => (int) $equipe->pivot->score,
            ])->values(),
        ];
    }
}
