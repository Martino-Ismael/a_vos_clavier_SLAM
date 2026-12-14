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
|   9 à 13  : admin (une page /admin + des routes /api/admin/...)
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

    //route 12 : gestion du tournoi et des rounds (page : dashboard admin
    // « paramètres du tournoi », qui sert aussi aux routes 9, 10, 11 et 13)
    // Réservée aux administrateurs (permission Spatie gerer-donnees)
    Route::get('/admin', [AdminController::class, 'dashboard'])
        ->middleware('permission:gerer-donnees')
        ->name('admin.dashboard');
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
        //authentification : informations de la personne connectée (id, e-mail, nom),
        // 401 pour un visiteur (voir docs/authentification-api.md)
        Route::get('/user', CurrentUserController::class)->name('user');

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

        /*
        |----------------------------------------------------------------------
        | API admin : /api/admin/...
        |----------------------------------------------------------------------
        |
        | Réservée aux administrateurs : permission Spatie gerer-donnees,
        | portée par le rôle administrateur (RoleSeeder).
        | Exception à la règle « GET hors de auth » : les lectures admin
        | contiennent des données privées (adresses e-mail…), elles sont
        | donc protégées elles aussi.
        |
        */
        Route::middleware('permission:gerer-donnees')
            ->prefix('admin')
            ->name('admin.')
            ->group(function () {
                //route 9 : gestion des équipes (admin)
                Route::get('/equipes', [AdminController::class, 'listeEquipes'])
                    ->name('equipes.index');
                Route::put('/equipes/{equipe}', [AdminController::class, 'updateEquipe'])
                    ->name('equipes.update');
                Route::delete('/equipes/{equipe}', [AdminController::class, 'destroyEquipe'])
                    ->name('equipes.destroy');
                // Valider ou refuser l'inscription d'une équipe au tournoi
                Route::patch('/equipes/{equipe}/inscription', [AdminController::class, 'updateInscription'])
                    ->name('equipes.inscription.update');

                //route 10 : gestion des utilisateurs et des joueurs (admin)
                Route::get('/users', [AdminController::class, 'listeUsers'])
                    ->name('users.index');

                //route 11 : gestion des scores (admin)
                Route::put('/matchs/{match}/score', [AdminController::class, 'updateScore'])
                    ->name('matchs.score.update');
                Route::delete('/matchs/{match}/score', [AdminController::class, 'resetScore'])
                    ->name('matchs.score.destroy');
                // Corriger directement les points d'une équipe au classement
                Route::put('/classement/{equipe}', [AdminController::class, 'updateClassement'])
                    ->name('classement.update');

                //route 12 : gestion du tournoi et des rounds (admin)
                // Un seul tournoi : pas de paramètre {tournoi}
                Route::get('/tournoi', [AdminController::class, 'showTournoi'])
                    ->name('tournoi.show');
                Route::put('/tournoi', [AdminController::class, 'updateTournoi'])
                    ->name('tournoi.update');
                Route::post('/rounds', [AdminController::class, 'storeRound'])
                    ->name('rounds.store');
                Route::put('/rounds/{round}', [AdminController::class, 'updateRound'])
                    ->name('rounds.update');
                Route::delete('/rounds/{round}', [AdminController::class, 'destroyRound'])
                    ->name('rounds.destroy');
                // Un match appartient à un round : il se crée dans son round
                Route::post('/rounds/{round}/matchs', [AdminController::class, 'storeMatch'])
                    ->name('matchs.store');
                Route::put('/matchs/{match}', [AdminController::class, 'updateMatch'])
                    ->name('matchs.update');
                Route::delete('/matchs/{match}', [AdminController::class, 'destroyMatch'])
                    ->name('matchs.destroy');

                //route 13 : gestion du jeu vidéo du tournoi (admin, une seule fiche)
                Route::get('/jeu', [AdminController::class, 'showJeu'])
                    ->name('jeu.show');
                Route::put('/jeu', [AdminController::class, 'updateJeu'])
                    ->name('jeu.update');
            });
    });
});
