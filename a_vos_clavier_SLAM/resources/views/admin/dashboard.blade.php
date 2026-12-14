@extends('layouts.app')

@section('title', 'Administration du tournoi')

@section('content')
    {{--
        Route 12 : AdminController::dashboard() → view('admin.dashboard').
        Une seule page pour tout ce que gère l'administrateur (routes 9 à 13),
        remplie par resources/js/admin/dashboard.js.
    --}}
    <div class="mx-auto max-w-5xl pt-8">
        <h1 class="mb-6 text-3xl font-bold">Administration du tournoi</h1>

        <nav class="mb-8 flex flex-wrap gap-2 text-sm" aria-label="Sections de l'administration">
            @foreach ([
                'parametres' => 'Tournoi et jeu',
                'matchs' => 'Rounds, matchs et scores',
                'classement' => 'Classement',
                'equipes' => 'Équipes',
                'utilisateurs' => 'Utilisateurs',
            ] as $ancre => $libelle)
                <a href="#{{ $ancre }}" class="rounded-md bg-slate-800 px-4 py-2 hover:bg-slate-700">{{ $libelle }}</a>
            @endforeach
        </nav>

        <div data-vue="admin">
            <p class="text-slate-400">Chargement…</p>
        </div>
    </div>
@endsection
