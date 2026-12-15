<?php

namespace App\Http\Controllers;

use App\Http\Resources\JeuResource;
use App\Models\Jeu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Cahier des charges, partie C.6 « Gestion des jeux ».
 *
 * Consultation libre ; création, modification et suppression réservées
 * aux administrateurs (voir routes/web.php).
 */
class GameController extends Controller
{
    /**
     * List games : la liste complète des jeux présents dans le système.
     */
    public function listGames(): AnonymousResourceCollection
    {
        return JeuResource::collection(Jeu::query()->orderBy('titre')->get());
    }

    /**
     * Create a game : entrée = titre du jeu et url de son image.
     * Sortie = HTTP 201 Created avec les données du jeu ajouté, erreur sinon.
     */
    public function createGame(Request $request): JsonResponse
    {
        $donnees = $request->validate([
            'titre' => ['required', 'string', 'max:255', 'unique:jeux,titre'],
            'url_image' => ['required', 'string', 'max:255'],
        ]);

        $jeu = Jeu::create($donnees);

        return (new JeuResource($jeu))->response()->setStatusCode(201);
    }

    /**
     * Get a game : les détails précis d'un jeu.
     */
    public function getGame(Jeu $jeu): JeuResource
    {
        return new JeuResource($jeu);
    }

    /**
     * Update a game : entrée = id du jeu et informations à mettre à jour
     * (une seule suffit). Sortie = les détails du jeu mis à jour.
     */
    public function updateGame(Request $request, Jeu $jeu): JeuResource
    {
        $donnees = $request->validate([
            'titre' => ['sometimes', 'required', 'string', 'max:255', 'unique:jeux,titre,'.$jeu->id],
            'url_image' => ['sometimes', 'required', 'string', 'max:255'],
        ]);

        $jeu->update($donnees);

        return new JeuResource($jeu);
    }

    /**
     * Delete a game : supprime définitivement le jeu.
     * Sortie = un message de succès confirmant la suppression.
     */
    public function deleteGame(Jeu $jeu): JsonResponse
    {
        $jeu->delete();

        return response()->json(['message' => 'Le jeu a été supprimé.']);
    }
}
