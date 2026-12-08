<?php

use App\Http\Controllers\Api\CurrentUserController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'accueil')->name('accueil');

// Pages de connexion et d'inscription : leur formulaire appelle l'API
// (POST /api/login et /api/register). Une personne déjà connectée est renvoyée à l'accueil.
Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::view('/register', 'auth.register')->name('register');
});

/*
|--------------------------------------------------------------------------
| API
|--------------------------------------------------------------------------
|
| Les routes de l'API sont dans le groupe « web » : elles partagent la
| session, et le cookie de session sert de jeton d'authentification.
| La connexion, l'inscription et la déconnexion sont fournies par Fortify
| (POST /api/login, /api/register, /api/logout, voir config/fortify.php).
|
*/
Route::prefix('api')->name('api.')->group(function () {
    // Consultation libre : les routes GET des données vont ici.

    Route::middleware('auth')->group(function () {
        // Get the current authenticated user
        Route::get('/user', CurrentUserController::class)->name('user');

        // Création, modification et suppression : réservées aux administrateurs.
        // Les routes POST, PUT, PATCH et DELETE des données vont ici.
        Route::middleware('permission:gerer-donnees')->group(function () {
            //
        });
    });
});
