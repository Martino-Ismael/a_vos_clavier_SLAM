<?php

namespace App\Http\Controllers;

use App\Http\Resources\PlayerResource;
use App\Models\Joueur;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Gestion des joueurs (cahier des charges, section 5).
 *
 * Consultation libre ; création, modification et suppression réservées aux
 * administrateurs (voir routes/web.php). Un joueur est créé avec son seul
 * tagname : son équipe est attribuée ensuite par « Add a player to a team ».
 */
class PlayerController extends Controller
{
    /**
     * Routes 7 et 8 : page du joueur connecté (son profil et son équipe).
     */
    public function dashboard(): View
    {
        return view('joueur.dashboard');
    }

    /**
     * List players : la liste complète des joueurs.
     */
    public function listPlayers(): AnonymousResourceCollection
    {
        return PlayerResource::collection(Joueur::orderBy('tagname')->get());
    }

    /**
     * Create a player : entrée = tagname. Répond 201 avec le joueur créé,
     * 422 si les données sont invalides.
     */
    public function createPlayer(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tagname' => ['required', 'string', 'max:255'],
            'url_avatar' => ['nullable', 'string', 'max:2048'],
        ]);

        $player = Joueur::create($data);

        return (new PlayerResource($player))->response()->setStatusCode(201);
    }

    /**
     * Get a player : les détails d'un joueur (404 s'il n'existe pas).
     */
    public function getPlayer(Joueur $player): PlayerResource
    {
        return new PlayerResource($player);
    }

    /**
     * Update a player : modifie les champs fournis, renvoie le joueur à jour.
     */
    public function updatePlayer(Request $request, Joueur $player): PlayerResource
    {
        $data = $request->validate([
            'tagname' => ['sometimes', 'required', 'string', 'max:255'],
            'url_avatar' => ['sometimes', 'nullable', 'string', 'max:2048'],
        ]);

        $player->update($data);

        return new PlayerResource($player);
    }

    /**
     * Delete a player : suppression définitive, message de succès.
     */
    public function deletePlayer(Joueur $player): JsonResponse
    {
        $player->delete();

        return response()->json(['message' => 'Le joueur a été supprimé.']);
    }
}
