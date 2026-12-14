<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

/**
 * Pages de connexion et d'inscription (routes 2 et 3 de routes/web.php).
 *
 * Elles affichent seulement le formulaire : il est envoyé en JavaScript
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
}
