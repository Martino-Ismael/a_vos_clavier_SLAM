<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Pages de connexion et d'inscription (routes 2 et 3 de routes/web.php) et
 * « Get the current authenticated user » (cahier des charges, section 1).
 *
 * Les pages affichent seulement le formulaire : il est envoyé en JavaScript
 * (resources/js/auth.js) à POST /api/login et POST /api/register, fournis par
 * Fortify (voir config/fortify.php et docs/authentification-api.md).
 */
class AuthController extends Controller
{
    /**
     * Route 2 : page de connexion.
     */
    public function login(): View
    {
        return view('auth.login');
    }

    /**
     * Route 3 : page d'inscription d'un joueur.
     */
    public function register(): View
    {
        return view('auth.register');
    }

    /**
     * Get the current authenticated user : entrée = le cookie de session.
     * Sortie = les informations publiques (id, e-mail, nom). Le middleware
     * auth a déjà vérifié qu'une personne est connectée (sinon 401).
     */
    public function getCurrentUser(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
