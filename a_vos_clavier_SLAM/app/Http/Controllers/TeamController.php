<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

/**
 * Équipes, côté joueur (route 6 de routes/web.php).
 *
 * Pour l'instant, seulement la page : les données (créer, rejoindre,
 * inscrire une équipe) passent par les routes /api/equipes, à écrire.
 */
class TeamController extends Controller
{
    /**
     * Route 6 : page pour créer ou rejoindre une équipe
     * (personne connectée sans équipe, voir EquipePolicy::create).
     */
    public function create(): View
    {
        return view('equipes.creer');
    }
}
