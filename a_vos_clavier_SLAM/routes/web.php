<?php

use App\Http\Controllers\AccueilController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Api\CurrentUserController;
use App\Http\Controllers\AuthentificationController;
use App\Http\Controllers\EquipeController;
use App\Http\Controllers\JoueurController;
use App\Http\Controllers\TournoiController;
use App\Models\Equipe;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Numérotation
|--------------------------------------------------------------------------
|
| Un numéro par fonction du cahier des charges (13 fonctions) :
|   1 à 3   : générique (accueil, connexion, inscription)
|   4 à 8   : joueur (scores, bracket, équipe, profil)
|   9 à 13  : admin
| Une fonction peut avoir plusieurs routes (une page et ses données JSON) :
| son numéro apparaît alors dans le bloc des pages ET dans le bloc API.
|
*/

/*
|--------------------------------------------------------------------------
| Pages génériques
|--------------------------------------------------------------------------
|
| Ces routes affichent seulement les pages : l'envoi des formulaires se
| fait en POST vers /api/login et /api/register, fournis par Fortify
| (mode API, voir config/fortify.php).
|
*/

//route 1 : page d'accueil (publique : visiteur et personne connectée)
Route::get('/', [AccueilController::class, 'index'])->name('accueil');

// Réservé aux visiteurs : une personne déjà connectée est redirigée.
Route::middleware('guest')->group(function () {
    //route 2 : page de connexion (le nom 'login' sert aussi au middleware 'auth')
    Route::get('/login', [AuthentificationController::class, 'login'])->name('login');

    //route 3 : page d'inscription d'un joueur
    Route::get('/register', [AuthentificationController::class, 'register'])->name('register');
});

/*
|--------------------------------------------------------------------------
| Pages du tournoi (consultation libre)
|--------------------------------------------------------------------------
|
| Un seul tournoi : pas de paramètre {tournoi}. Hiérarchie : tournoi >
| rounds > matchs. Les pages se rafraîchissent « en direct » en appelant
| les routes GET /api/... correspondantes.
|
*/

//route 4 : scores et classement en direct (pages : tournoi, round, match)
Route::prefix('scores')->name('scores.')->group(function () {
    Route::get('/', [TournoiController::class, 'scoresTournoi'])->name('tournoi');
    Route::get('/rounds/{round}', [TournoiController::class, 'scoresRound'])->name('round');
    Route::get('/matchs/{match}', [TournoiController::class, 'scoresMatch'])->name('match');
});

//route 5 : bracket en direct (page)
Route::get('/bracket', [TournoiController::class, 'bracket'])->name('bracket');

/*
|--------------------------------------------------------------------------
| Pages réservées aux personnes connectées
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    //route 6 : création d'une équipe ou inscription dans une équipe (page)
    // Seulement pour un joueur sans équipe (EquipePolicy::create)
    Route::get('/equipes/creer', [EquipeController::class, 'create'])
        ->can('create', Equipe::class)
        ->name('equipes.create');

    //route 7 : gestion de son profil (page : dashboard joueur + équipe,
    // qui sert aussi à la route 8, gestion de son équipe)
    Route::get('/dashboard', [JoueurController::class, 'dashboard'])->name('dashboard');

    // Administration : réservée au rôle administrateur
    Route::middleware('permission:gerer-utilisateurs')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            //route 9 : gestion des équipes (admin) — à faire

            //route 10 : gestion des utilisateurs et des joueurs (admin)
            Route::get('/users', [AdminController::class, 'index'])->name('users');

            //route 11 : gestion des scores (admin) — à faire

            //route 12 : gestion du tournoi et des rounds (admin) — à faire

            //route 13 : gestion du jeu (admin) — à faire
        });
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
| Règle du projet (docs/authentification-api.md) : les GET hors du groupe
| auth, les POST, PUT, PATCH et DELETE dans le groupe auth.
|
*/

Route::prefix('api')->name('api.')->group(function () {
    //route 4 : scores et classement en direct (données JSON, consultation libre)
    Route::get('/scores', [TournoiController::class, 'scoresTournoiJson'])->name('scores.tournoi');
    Route::get('/rounds/{round}/scores', [TournoiController::class, 'scoresRoundJson'])->name('scores.round');
    Route::get('/matchs/{match}/scores', [TournoiController::class, 'scoresMatchJson'])->name('scores.match');

    //route 5 : bracket en direct (données JSON, consultation libre)
    Route::get('/bracket', [TournoiController::class, 'bracketJson'])->name('bracket');

    //route 6 : liste des équipes, pour choisir celle à rejoindre (consultation libre)
    Route::get('/equipes', [EquipeController::class, 'index'])->name('equipes.index');

    Route::middleware('auth')->group(function () {
        //route 6 : créer une équipe (joueur sans équipe, EquipePolicy::create)
        Route::post('/equipes', [EquipeController::class, 'store'])
            ->can('create', Equipe::class)
            ->name('equipes.store');

        //route 6 : rejoindre une équipe (joueur sans équipe, EquipePolicy::rejoindre)
        Route::post('/equipes/{equipe}/membres', [EquipeController::class, 'rejoindre'])
            ->can('rejoindre', 'equipe')
            ->name('equipes.membres.store');

        //route 6 : inscrire son équipe au tournoi (membre de l'équipe, EquipePolicy::update)
        Route::post('/equipes/{equipe}/inscription', [EquipeController::class, 'inscrire'])
            ->can('update', 'equipe')
            ->name('equipes.inscription.store');

        //route 7 : modifier son profil (chacun ne modifie que le sien)
        Route::put('/profil', [JoueurController::class, 'updateProfil'])->name('profil.update');

        //route 8 : gestion de son équipe (membre de CETTE équipe, EquipePolicy::update)
        Route::middleware('can:update,equipe')->group(function () {
            Route::put('/equipes/{equipe}', [EquipeController::class, 'update'])
                ->name('equipes.update');
            Route::delete('/equipes/{equipe}/membres/{user}', [EquipeController::class, 'retirerMembre'])
                ->name('equipes.membres.destroy');
        });
    });
});