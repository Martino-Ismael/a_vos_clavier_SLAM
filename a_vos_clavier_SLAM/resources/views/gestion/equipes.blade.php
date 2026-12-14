@extends('layouts.app')

@section('title', 'Équipes et joueurs')

@section('content')
    <div class="mx-auto max-w-6xl pt-8">
        <h1 class="mb-6 text-3xl font-bold">Équipes et joueurs</h1>

        @include('gestion._menu')

        {{-- Rempli par resources/js/gestion/equipes.js --}}
        <div data-vue="gestion-equipes">
            <p class="text-slate-400">Chargement…</p>
        </div>
    </div>
@endsection
