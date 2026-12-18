<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('database seeding adds fictional players and matches without changing teams', function () {
    $this->seed(DatabaseSeeder::class);

    $equipes = DB::table('equipes')->get(['id', 'points_tournoi']);
    $joueursParEquipe = DB::table('joueurs')
        ->select('equipe_id')
        ->selectRaw('COUNT(*) AS total')
        ->groupBy('equipe_id')
        ->get();
    $participantsParMatch = DB::table('equipe_match')
        ->select('match_id')
        ->selectRaw('COUNT(*) AS total')
        ->groupBy('match_id')
        ->get();

    expect($equipes)->toHaveCount(12);
    expect($equipes->every(fn ($equipe): bool => $equipe->points_tournoi === 0))->toBeTrue();
    expect($joueursParEquipe)->toHaveCount(12);
    expect($joueursParEquipe->every(fn ($equipe): bool => (int) $equipe->total === 5))->toBeTrue();
    expect(DB::table('rounds')->count())->toBe(3);
    expect(DB::table('matchs')->count())->toBe(18);
    expect($participantsParMatch)->toHaveCount(18);
    expect($participantsParMatch->every(fn ($match): bool => (int) $match->total === 2))->toBeTrue();
    expect(DB::table('equipe_match')->where('score', '<', 0)->orWhere('score', '>', 13)->exists())->toBeFalse();
});
