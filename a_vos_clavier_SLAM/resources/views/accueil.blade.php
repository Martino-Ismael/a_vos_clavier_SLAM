@extends('layouts.app')

@section('title', 'Accueil')

@section('content')
    <section class="mx-auto mt-12 max-w-5xl text-center">
        <h1 class="text-4xl font-bold sm:text-5xl">Rechercher un jeu ou une équipe</h1>

        {{-- À brancher sur l'API des jeux et des équipes --}}
        <input type="search" placeholder="Rechercher" aria-label="Rechercher un jeu ou une équipe" disabled
               class="mt-8 w-full rounded-md border border-green-500 bg-black px-4 py-3">

        {{-- Boutons de gestion : affichés aux administrateurs seulement (l'API les protège aussi) --}}
        @role('administrateur')
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <a href="#" class="rounded-md bg-green-500 px-4 py-2 font-medium text-black hover:bg-green-400">Paramètres du tournoi</a>
                <a href="#" class="rounded-md bg-green-500 px-4 py-2 font-medium text-black hover:bg-green-400">Nouveau match</a>
                <a href="#" class="rounded-md bg-green-500 px-4 py-2 font-medium text-black hover:bg-green-400">Nouveau résultat</a>
            </div>
        @endrole
    </section>

    {{-- À venir : sections « Jeux » et « Équipes » du tournoi, quand leurs routes d'API existeront --}}
@endsection
