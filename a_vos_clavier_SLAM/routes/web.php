<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\RoundController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TournamentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\FormatController;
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
Route::view('/', 'accueil')->name('accueil');

// Réservé aux visiteurs : une personne déjà connectée est redirigée.
Route::middleware('guest')->group(function () {
    //route 2 : page de connexion (le nom 'login' sert aussi au middleware 'auth')
    Route::get('/login', [AuthController::class, 'login'])->name('login');

    //route 3 : page d'inscription d'un joueur
    Route::get('/register', [AuthController::class, 'register'])->name('register');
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
    Route::get('/', [TournamentController::class, 'scoresTournoi'])->name('tournoi');
    Route::get('/rounds/{round}', [TournamentController::class, 'scoresRound'])->name('round');
    Route::get('/matchs/{match}', [TournamentController::class, 'scoresMatch'])->name('match');
});

//route 5 : bracket en direct (page)
Route::get('/bracket', [TournamentController::class, 'bracket'])->name('bracket');

/*
|--------------------------------------------------------------------------
| Pages réservées aux personnes connectées
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    //route 6 : création d'une équipe ou inscription dans une équipe (page)
    // Seulement pour un joueur sans équipe (EquipePolicy::create)
    Route::get('/equipes/creer', [TeamController::class, 'create'])
        ->can('create', Equipe::class)
        ->name('equipes.create');

    //route 7 : gestion de son profil (page : dashboard joueur + équipe,
    // qui sert aussi à la route 8, gestion de son équipe)
    Route::get('/dashboard', [PlayerController::class, 'dashboard'])->name('dashboard');

    //route 12 : gestion du tournoi et des rounds (page : dashboard admin
    // « paramètres du tournoi », qui sert aussi aux routes 9, 10, 11 et 13)
    // Réservée aux administrateurs (permission Spatie gerer-donnees)
    Route::get('/admin', [UserController::class, 'dashboard'])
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
    Route::get('/scores', [TournamentController::class, 'scoresTournoiJson'])->name('scores.tournoi');
    Route::get('/rounds/{round}/scores', [TournamentController::class, 'scoresRoundJson'])->name('scores.round');
    Route::get('/matchs/{match}/scores', [TournamentController::class, 'scoresMatchJson'])->name('scores.match');

    //route 5 : bracket en direct (données JSON, consultation libre)
    Route::get('/bracket', [TournamentController::class, 'bracketJson'])->name('bracket');

    //route 6 : liste des équipes, pour choisir celle à rejoindre (consultation libre)
    Route::get('/equipes', [TeamController::class, 'index'])->name('equipes.index');

    //route 10 (cahier C.5) : gestion des joueurs (consultation libre)
    Route::get('/joueurs', [PlayerController::class, 'listPlayers'])->name('joueurs.index');
    Route::get('/joueurs/{player}', [PlayerController::class, 'getPlayer'])->name('joueurs.show');

    //route 13 (cahier C.6) : gestion des jeux (consultation libre)
    Route::get('/jeux', [GameController::class, 'listGames'])->name('jeux.index');
    Route::get('/jeux/{jeu}', [GameController::class, 'getGame'])->name('jeux.show');

    //routes 4 et 12 (cahier C.7) : rounds et matchs d'un tournoi (consultation libre)
    Route::get('/tournois/{tournoi}/rounds', [RoundController::class, 'listRoundsForTournament'])->name('tournois.rounds.index');
    Route::get('/tournois/{tournoi}/rounds/{round}', [RoundController::class, 'getRoundInTournament'])->name('tournois.rounds.show');
    Route::get('/tournois/{tournoi}/matchs', [MatchController::class, 'listMatchesForTournament'])->name('tournois.matchs.index');
    Route::get('/tournois/{tournoi}/matchs/{match}', [MatchController::class, 'getMatchInTournament'])->name('tournois.matchs.show');

    //route 9 (cahier C.4) : gestion des équipes (consultation libre)
    Route::get('/tournois/{tournoi}/equipes', [TeamController::class, 'listTeamsForTournament'])->name('tournois.equipes.index');
    Route::get('/tournois/{tournoi}/equipes/{equipe}', [TeamController::class, 'findTeam'])->name('tournois.equipes.show');

    Route::middleware('auth')->group(function () {
        //authentification (cahier C.1) : Get the current authenticated user (id, e-mail, nom),
        // 401 pour un visiteur (voir docs/authentification-api.md)
        Route::get('/user', [AuthController::class, 'getCurrentUser'])->name('user');

        //route 7 (cahier C.2) : gestion des utilisateurs. Chacun ne modifie que son
        // propre compte, un administrateur tous (vérifié dans UserController).
        // Get a user by id est ici, dans auth : il renvoie l'adresse e-mail.
        Route::get('/users/{user}', [UserController::class, 'getUserById'])->name('users.show');
        Route::put('/users/{user}', [UserController::class, 'updateUserDetails'])->name('users.update');
        Route::put('/users/{user}/password', [UserController::class, 'updateUserPassword'])->name('users.password.update');

        //route 6 : créer une équipe (joueur sans équipe, EquipePolicy::create)
        Route::post('/equipes', [TeamController::class, 'store'])
            ->can('create', Equipe::class)
            ->name('equipes.store');

        //route 6 : rejoindre une équipe (joueur sans équipe, EquipePolicy::rejoindre)
        Route::post('/equipes/{equipe}/membres', [TeamController::class, 'rejoindre'])
            ->can('rejoindre', 'equipe')
            ->name('equipes.membres.store');

        //route 6 : inscrire son équipe au tournoi (membre de l'équipe, EquipePolicy::update)
        Route::post('/equipes/{equipe}/inscription', [TeamController::class, 'inscrire'])
            ->can('update', 'equipe')
            ->name('equipes.inscription.store');

        //route 8 : gestion de son équipe (membre de CETTE équipe, EquipePolicy::update)
        Route::middleware('can:update,equipe')->group(function () {
            Route::put('/equipes/{equipe}', [TeamController::class, 'update'])
                ->name('equipes.update');
            Route::delete('/equipes/{equipe}/membres/{user}', [TeamController::class, 'retirerMembre'])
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
                Route::get('/equipes', [UserController::class, 'listeEquipes'])
                    ->name('equipes.index');
                Route::put('/equipes/{equipe}', [UserController::class, 'updateEquipe'])
                    ->name('equipes.update');
                Route::delete('/equipes/{equipe}', [UserController::class, 'destroyEquipe'])
                    ->name('equipes.destroy');
                // Valider ou refuser l'inscription d'une équipe au tournoi
                Route::patch('/equipes/{equipe}/inscription', [UserController::class, 'updateInscription'])
                    ->name('equipes.inscription.update');

                //route 10 : gestion des utilisateurs et des joueurs (admin)
                Route::get('/users', [UserController::class, 'listeUsers'])
                    ->name('users.index');

                //route 11 : gestion des scores (admin)
                // La saisie du score est la route « Update match points » du cahier (C.7, plus bas)
                Route::delete('/matchs/{match}/score', [UserController::class, 'resetScore'])
                    ->name('matchs.score.destroy');
                // Corriger directement les points d'une équipe au classement
                Route::put('/classement/{equipe}', [UserController::class, 'updateClassement'])
                    ->name('classement.update');

                //route 12 : gestion du tournoi (admin) ; rounds et matchs : cahier C.7, plus bas
                // Un seul tournoi : pas de paramètre {tournoi}
                Route::get('/tournoi', [UserController::class, 'showTournoi'])
                    ->name('tournoi.show');
                Route::put('/tournoi', [UserController::class, 'updateTournoi'])
                    ->name('tournoi.update');
            });

        /*
        |----------------------------------------------------------------------
        | Cahier des charges C.4, C.5, C.6 et C.7 : écritures (administrateurs)
        |----------------------------------------------------------------------
        */
        Route::middleware('permission:gerer-donnees')->group(function () {
            //route 9 (cahier C.4) : gestion des équipes d'un tournoi
            Route::post('/tournois/{tournoi}/equipes', [TeamController::class, 'createTeamInTournament'])->name('tournois.equipes.store');
            Route::put('/tournois/{tournoi}/equipes/{equipe}', [TeamController::class, 'updateTeamInTournament'])->name('tournois.equipes.update');
            Route::delete('/tournois/{tournoi}/equipes/{equipe}', [TeamController::class, 'removeTeamFromTournament'])->name('tournois.equipes.destroy');

            //route 9 (cahier C.4) : joueurs d'une équipe
            Route::post('/tournois/{tournoi}/equipes/{equipe}/joueurs/{joueur}', [TeamController::class, 'addPlayerToTeam'])->name('tournois.equipes.joueurs.store');
            Route::delete('/tournois/{tournoi}/equipes/{equipe}/joueurs/{joueur}', [TeamController::class, 'removePlayerFromTeam'])->name('tournois.equipes.joueurs.destroy');

            //route 10 (cahier C.5) : gestion des joueurs
            Route::post('/joueurs', [PlayerController::class, 'createPlayer'])->name('joueurs.store');
            Route::put('/joueurs/{player}', [PlayerController::class, 'updatePlayer'])->name('joueurs.update');
            Route::delete('/joueurs/{player}', [PlayerController::class, 'deletePlayer'])->name('joueurs.destroy');

            //route 13 (cahier C.6) : gestion des jeux
            Route::post('/jeux', [GameController::class, 'createGame'])->name('jeux.store');
            Route::put('/jeux/{jeu}', [GameController::class, 'updateGame'])->name('jeux.update');
            Route::delete('/jeux/{jeu}', [GameController::class, 'deleteGame'])->name('jeux.destroy');

            //route 12 : format du tournoi, tirage au sort des poules
            Route::get('/tournois/{tournoi}/poules/tirage', [FormatController::class, 'tirerPoules'])->name('tournois.poules.tirage');

            //route 12 (cahier C.7) : rounds d'un tournoi
            Route::post('/tournois/{tournoi}/rounds', [RoundController::class, 'createRoundsInTournament'])->name('tournois.rounds.store');
            Route::delete('/tournois/{tournoi}/rounds/{round}', [RoundController::class, 'deleteRoundInTournament'])->name('tournois.rounds.destroy');

            //route 12 (cahier C.7) : matchs d'un round (un match ou un lot de matchs)
            Route::post('/rounds/{round}/matchs', [MatchController::class, 'createMatchInRound'])->name('rounds.matchs.store');
            Route::post('/rounds/{round}/matchs/lot', [MatchController::class, 'createMatchesInRound'])->name('rounds.matchs.store-many');
            Route::delete('/rounds/{round}/matchs/{match}', [MatchController::class, 'deleteMatchInRound'])->name('rounds.matchs.destroy');

            //route 11 (cahier C.7) : Update match points (score d'une équipe dans un match)
            Route::put('/tournois/{tournoi}/matchs/{match}/score', [MatchController::class, 'updateMatchPoints'])->name('tournois.matchs.score.update');
        });
    });
});
