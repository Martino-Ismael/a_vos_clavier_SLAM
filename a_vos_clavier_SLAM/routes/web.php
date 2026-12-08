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
| Pages génériques
|--------------------------------------------------------------------------
|
| Accueil, connexion et inscription. Ces routes affichent seulement les
| pages : l'envoi des formulaires se fait en POST vers /api/login et
| /api/register, fournis par Fortify (mode API, voir config/fortify.php).
|
*/

// Publique : visiteur et personne connectée
Route::get('/', [AccueilController::class, 'index'])->name('accueil');

// Réservé aux visiteurs : une personne déjà connectée est redirigée.
// Le nom 'login' sert aussi au middleware 'auth', qui y renvoie les visiteurs.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthentificationController::class, 'login'])->name('login');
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

Route::get('/bracket', [TournoiController::class, 'bracket'])->name('bracket');

Route::prefix('scores')->name('scores.')->group(function () {
    Route::get('/', [TournoiController::class, 'scoresTournoi'])->name('tournoi');
    Route::get('/rounds/{round}', [TournoiController::class, 'scoresRound'])->name('round');
    Route::get('/matchs/{match}', [TournoiController::class, 'scoresMatch'])->name('match');
});

/*
|--------------------------------------------------------------------------
| Pages réservées aux personnes connectées
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    // Dashboard joueur + équipe : profil, membres, inscription au tournoi
    Route::get('/dashboard', [JoueurController::class, 'dashboard'])->name('dashboard');

    // Créer ou rejoindre une équipe : seulement pour un joueur sans équipe
    // (EquipePolicy::create)
    Route::get('/equipes/creer', [EquipeController::class, 'create'])
        ->can('create', Equipe::class)
        ->name('equipes.create');

    Route::middleware('permission:gerer-utilisateurs')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('/users', [AdminController::class, 'index'])->name('users');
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
    // Consultation libre : données « en direct » lues par les pages
    Route::get('/bracket', [TournoiController::class, 'bracketJson'])->name('bracket');
    Route::get('/scores', [TournoiController::class, 'scoresTournoiJson'])->name('scores.tournoi');
    Route::get('/rounds/{round}/scores', [TournoiController::class, 'scoresRoundJson'])->name('scores.round');
    Route::get('/matchs/{match}/scores', [TournoiController::class, 'scoresMatchJson'])->name('scores.match');
    Route::get('/equipes', [EquipeController::class, 'index'])->name('equipes.index');

    Route::middleware('auth')->group(function () {
        // Profil de la personne connectée
        Route::put('/profil', [JoueurController::class, 'updateProfil'])->name('profil.update');

        // Créer une équipe : joueur sans équipe (EquipePolicy::create)
        Route::post('/equipes', [EquipeController::class, 'store'])
            ->can('create', Equipe::class)
            ->name('equipes.store');

        // Rejoindre une équipe : joueur sans équipe (EquipePolicy::rejoindre)
        Route::post('/equipes/{equipe}/membres', [EquipeController::class, 'rejoindre'])
            ->can('rejoindre', 'equipe')
            ->name('equipes.membres.store');

        // Gérer l'équipe : tout membre de CETTE équipe (EquipePolicy::update)
        Route::middleware('can:update,equipe')->group(function () {
            Route::put('/equipes/{equipe}', [EquipeController::class, 'update'])
                ->name('equipes.update');
            Route::delete('/equipes/{equipe}/membres/{user}', [EquipeController::class, 'retirerMembre'])
                ->name('equipes.membres.destroy');
            Route::post('/equipes/{equipe}/inscription', [EquipeController::class, 'inscrire'])
                ->name('equipes.inscription.store');
        });
    });
});