@extends('layouts.app')

@section('title', 'Accueil')

@section('content')
    <section class="mx-auto mt-12 max-w-5xl text-center">
        <h1 class="text-4xl font-bold sm:text-5xl">Rechercher un jeu ou une équipe</h1>

        {{-- À brancher sur l'API des jeux et des équipes --}}
        <input type="search" placeholder="Rechercher" aria-label="Rechercher un jeu ou une équipe" disabled
               class="mt-8 w-full rounded-md border border-green-500 bg-black px-4 py-3">

        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <a href="{{ route('scores.tournoi') }}" class="rounded-md border border-white/30 px-4 py-2 font-medium hover:border-green-400">Scores en direct</a>
            <a href="{{ route('bracket') }}" class="rounded-md border border-white/30 px-4 py-2 font-medium hover:border-green-400">Bracket</a>
            @auth
                <a href="{{ route('dashboard') }}" class="rounded-md border border-white/30 px-4 py-2 font-medium hover:border-green-400">Mon équipe</a>
            @endauth
        </div>

        {{-- Boutons de gestion : affichés aux administrateurs seulement (les routes sont protégées aussi) --}}
        @role('administrateur')
            <div class="mt-4 flex flex-wrap justify-center gap-3">
                <a href="{{ route('admin.dashboard') }}#parametres" class="rounded-md bg-green-500 px-4 py-2 font-medium text-black hover:bg-green-400">Paramètres du tournoi</a>
                <a href="{{ route('admin.dashboard') }}#matchs" class="rounded-md bg-green-500 px-4 py-2 font-medium text-black hover:bg-green-400">Nouveau match</a>
                <a href="{{ route('admin.dashboard') }}#matchs" class="rounded-md bg-green-500 px-4 py-2 font-medium text-black hover:bg-green-400">Nouveau résultat</a>
            </div>
        @endrole
    </section>
@endsection
