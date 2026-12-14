@extends('layouts.app')

@section('title', 'Scores en direct')

@section('content')
    {{--
        Une seule vue pour les trois pages de la route 4 (TournamentController) :
          scoresTournoi()       → view('tournoi.scores')
          scoresRound($round)   → view('tournoi.scores', ['round' => $round])
          scoresMatch($match)   → view('tournoi.scores', ['match' => $match])
        Rempli par resources/js/tournoi/scores.js, rafraîchi toutes les 5 secondes.
    --}}
    <div class="mx-auto max-w-6xl pt-8" data-vue="scores"
         @isset($round) data-round="{{ $round->id }}" @endisset
         @isset($match) data-match="{{ $match->id }}" @endisset>
        <p class="text-slate-400">Chargement des scores…</p>
    </div>
@endsection
