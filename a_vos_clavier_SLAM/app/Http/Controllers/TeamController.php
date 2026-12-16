<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\Equipe;
use Illuminate\Contracts\View\View;

class TeamController extends Controller
{

    public function listTeamsForTournament(string $tournamentId): JsonResponse
    {
        abort_unless(DB::table('tournois')->where('id', $tournamentId)->exists(), 404);

        $teams = DB::table('equipes')
            ->where('tournoi_id', $tournamentId)
            ->orderBy('nom')
            ->get()
            ->map(fn(object $team): array => $this->teamWithPlayers($team));

        return response()->json(['data' => $teams]);
    }

    public function createTeamInTournament(Request $request, string $tournamentId): JsonResponse
    {
        abort_unless(DB::table('tournois')->where('id', $tournamentId)->exists(), 404);

        $data = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
            'url_image' => ['required', 'string', 'max:2048'],
        ]);

        $teamId = (string) Str::uuid();
        DB::table('equipes')->insert([
            'id' => $teamId,
            'tournoi_id' => $tournamentId,
            'nom' => $data['nom'],
            'url_image' => $data['url_image'],
            'points_tournoi' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'data' => $this->teamWithPlayers(
                DB::table('equipes')->where('id', $teamId)->first()
            ),
        ], 201);
    }

    public function findTeam(string $tournamentId, string $teamId): JsonResponse
    {
        $team = DB::table('equipes')->where('id', $teamId)->first();
        abort_if($team === null, 404);

        return response()->json(['data' => $this->teamWithPlayers($team)]);
    }

    public function updateTeamInTournament(Request $request, string $tournamentId, string $teamId): JsonResponse
    {
        $team = DB::table('equipes')
            ->where('id', $teamId)
            ->where('tournoi_id', $tournamentId)
            ->first();
        abort_if($team === null, 404);

        $data = $request->validate([
            'nom' => ['sometimes', 'required', 'string', 'max:255'],
            'url_image' => ['sometimes', 'required', 'string', 'max:2048'],
        ]);

        if ($data === []) {
            abort(422, 'Au moins un champ doit être fourni.');
        }

        $data['updated_at'] = now();
        DB::table('equipes')->where('id', $teamId)->update($data);

        return response()->json([
            'data' => $this->teamWithPlayers(
                DB::table('equipes')->where('id', $teamId)->first()
            ),
        ]);
    }

    public function removeTeamFromTournament(string $tournamentId, string $teamId): JsonResponse
    {
        $deleted = DB::table('equipes')
            ->where('id', $teamId)
            ->where('tournoi_id', $tournamentId)
            ->delete();
        abort_if($deleted === 0, 404);

        return response()->json([], 204);
    }

    public function addPlayerToTeam(
        Request $request,
        string $tournamentId,
        string $teamId,
        string $playerId
    ): JsonResponse {
        abort_unless(DB::table('equipes')->where('id', $teamId)->exists(), 404);

        $data = $request->validate([
            'tagname' => ['required', 'string', 'max:255'],
            'url_avatar' => ['sometimes', 'nullable', 'string', 'max:2048'],
        ]);

        $playerId = (string) Str::uuid();
        DB::table('joueurs')->insert([
            'id' => $playerId,
            'equipe_id' => $teamId,
            'tagname' => $data['tagname'],
            'url_avatar' => $data['url_avatar'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'data' => DB::table('joueurs')->where('id', $playerId)->first(),
        ], 201);
    }

    public function removePlayerFromTeam(
        string $tournamentId,
        string $teamId,
        string $playerId
    ): JsonResponse {
        $deleted = DB::table('joueurs')
            ->where('id', $playerId)
            ->where('equipe_id', $teamId)
            ->delete();
        abort_if($deleted === 0, 404);

        return response()->json([], 204);
    }

    private function teamWithPlayers(object $team): array
    {
        return [
            ...((array) $team),
            'players' => DB::table('joueurs')
                ->where('equipe_id', $team->id)
                ->orderBy('tagname')
                ->get(),
        ];
    }
}
