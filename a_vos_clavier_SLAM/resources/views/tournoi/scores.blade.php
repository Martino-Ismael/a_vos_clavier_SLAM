@extends('layouts.app')

@section('title', 'Scores en direct')

@section('content')
    {{-- Rempli par resources/js/tournoi/scores.js, rafraîchi toutes les 5 secondes --}}
    <div class="mx-auto max-w-6xl pt-8" data-vue="scores">
        <p class="text-slate-400">Chargement des scores…</p>
    </div>
@endsection
