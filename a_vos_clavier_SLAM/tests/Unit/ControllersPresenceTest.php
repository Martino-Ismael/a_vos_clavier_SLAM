<?php

namespace Tests\Unit;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\RoundController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TournamentController;
use App\Http\Controllers\UserController;
use PHPUnit\Framework\TestCase;

class ControllersPresenceTest extends TestCase
{
//TEST fait par IA : 

    /**
     * @param object $controller
     * @param string[] $methods
     */
    private function assertMethodsExist(object $controller, array $methods): void
    {
        foreach ($methods as $method) {
            $this->assertTrue(
                method_exists($controller, $method),
                sprintf('Méthode manquante : %s::%s()', $controller::class, $method)
            );
        }
    }

    public function test_all_38_functions_exist_in_controllers(): void
    {
        $this->assertMethodsExist(new AuthController(), [
            'login',
            'register',
            'getCurrentUser',
        ]);

        $this->assertMethodsExist(new UserController(), [
            'getUserById',
            'updateUserDetails',
            'updateUserPassword',
        ]);

        $this->assertMethodsExist(new TournamentController(), [
            'listTournaments',
            'createTournament',
            'getTournament',
            'updateTournament',
            'deleteTournament',
        ]);

        $this->assertMethodsExist(new TeamController(), [
            'listTeamsForTournament',
            'createTeamInTournament',
            'findTeam',
            'updateTeamInTournament',
            'removeTeamFromTournament',
            'addPlayerToTeam',
            'removePlayerFromTeam',
        ]);

        $this->assertMethodsExist(new PlayerController(), [
            'listPlayers',
            'createPlayer',
            'getPlayer',
            'updatePlayer',
            'deletePlayer',
        ]);

        $this->assertMethodsExist(new GameController(), [
            'listGames',
            'createGame',
            'getGame',
            'updateGame',
            'deleteGame',
        ]);

        $this->assertMethodsExist(new RoundController(), [
            'listRoundsForTournament',
            'getRoundInTournament',
            'createRoundsInTournament',
            'deleteRoundInTournament',
        ]);

        $this->assertMethodsExist(new MatchController(), [
            'listMatchesForTournament',
            'getMatchInTournament',
            'createMatchInRound',
            'createMatchesInRound',
            'deleteMatchInRound',
            'updateMatchPoints',
        ]);
    }
}
