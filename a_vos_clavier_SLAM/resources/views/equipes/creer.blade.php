@extends('layouts.app')

@section('title', 'Créer ou rejoindre une équipe')

@section('content')
    {{--
        Route 6 : EquipeController::create() → view('equipes.creer').
        Réservée à une personne connectée sans équipe (EquipePolicy::create).
        Remplie par resources/js/joueur/equipe-creer.js.
    --}}
    <div class="mx-auto max-w-5xl pt-8">
        <h1 class="mb-2 text-3xl font-bold">Créer ou rejoindre une équipe</h1>
        <p class="mb-8 text-slate-400">Crée ton équipe ou rejoins une équipe du tournoi. Un joueur ne peut être que dans une seule équipe.</p>

        <div data-vue="equipe-creer"
             data-utilisateur-id="{{ auth()->id() }}"
             data-utilisateur-nom="{{ auth()->user()?->name }}"
             data-utilisateur-email="{{ auth()->user()?->email }}">
            <p class="text-slate-400">Chargement…</p>
        </div>
    </div>
@endsection
