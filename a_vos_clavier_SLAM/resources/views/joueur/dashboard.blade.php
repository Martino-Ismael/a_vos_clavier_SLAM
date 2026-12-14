@extends('layouts.app')

@section('title', 'Mon équipe')

@section('content')
    {{--
        Routes 7 et 8 : JoueurController::dashboard() → view('joueur.dashboard').
        Le joueur connecté gère son profil et son équipe.
        Rempli par resources/js/joueur/dashboard.js.
    --}}
    <div class="mx-auto max-w-5xl pt-8">
        <h1 class="mb-8 text-3xl font-bold">Mon équipe et mon profil</h1>

        <div data-vue="dashboard-joueur"
             data-utilisateur-id="{{ auth()->id() }}"
             data-utilisateur-nom="{{ auth()->user()?->name }}"
             data-utilisateur-email="{{ auth()->user()?->email }}">
            <p class="text-slate-400">Chargement…</p>
        </div>
    </div>
@endsection
