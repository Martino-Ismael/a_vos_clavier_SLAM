<?php

namespace App\Http\Controllers;

use App\Http\Resources\RoundResource;
use App\Http\Resources\TournoiResource;
use App\Models\Round;
use App\Models\Tournoi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Cahier des charges, partie C.7 « Gestion des matchs et des rounds
 * (sous-ensemble de Tournoi) » : la partie rounds.
 *
 * Le cahier ne prévoit pas de modification d'un round : seulement lister,
 * afficher, créer (par lot) et supprimer.
 */
class RoundController extends Controller
{
    /**
     * List rounds for a tournament : pour chaque round, ID, nom et liste des
     * IDs des matchs qui le composent.
     */
    public function listRoundsForTournament(Tournoi $tournoi): AnonymousResourceCollection
    {
        return RoundResource::collection($tournoi->rounds()->with('matchs')->get());
    }

    /**
     * Get a round in a tournament : les détails du round.
     */
    public function getRoundInTournament(Tournoi $tournoi, Round $round): RoundResource
    {
        $this->verifierAppartenance($tournoi, $round);

        return new RoundResource($round->load('matchs'));
    }

    /**
     * Create rounds in a tournament : entrée = un tableau JSON « rounds » avec,
     * pour chaque round, l'id et le numéro du round.
     * Sortie = le tournoi mis à jour avec sa liste de rounds.
     */
    public function createRoundsInTournament(Request $request, Tournoi $tournoi): JsonResponse
    {
        $donnees = $request->validate([
            'rounds' => ['required', 'array', 'min:1'],
            'rounds.*.id' => ['required', 'uuid', 'distinct', 'unique:rounds,id'],
            'rounds.*.numero_round' => [
                'required',
                'integer',
                'min:1',
                'distinct',
                // Un numéro de round est unique dans un tournoi
                Rule::unique('rounds', 'numero_round')->where('tournoi_id', $tournoi->id),
            ],
        ]);

        // Tout ou rien : si un round échoue, aucun n'est créé
        DB::transaction(function () use ($tournoi, $donnees): void {
            foreach ($donnees['rounds'] as $round) {
                $tournoi->rounds()->create([
                    'id' => $round['id'],
                    'numero_round' => $round['numero_round'],
                ]);
            }
        });

        return $this->tournoiAvecRounds($tournoi)->response()->setStatusCode(201);
    }

    /**
     * Delete a round in a tournament : supprime le round (et ses matchs).
     * Sortie = le tournoi mis à jour avec sa liste de rounds.
     */
    public function deleteRoundInTournament(Tournoi $tournoi, Round $round): TournoiResource
    {
        $this->verifierAppartenance($tournoi, $round);

        $round->delete();

        return $this->tournoiAvecRounds($tournoi);
    }

    /**
     * Un round d'un autre tournoi répond 404, comme un round inexistant.
     */
    private function verifierAppartenance(Tournoi $tournoi, Round $round): void
    {
        abort_unless($round->tournoi_id === $tournoi->id, 404);
    }

    private function tournoiAvecRounds(Tournoi $tournoi): TournoiResource
    {
        return new TournoiResource($tournoi->load('rounds.matchs'));
    }
}
