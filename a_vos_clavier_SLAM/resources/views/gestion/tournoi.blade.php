@extends('layouts.app')

@section('title', 'Paramètres du tournoi')

@section('content')
    <div class="mx-auto max-w-5xl pt-8">
        <h1 class="mb-6 text-3xl font-bold">Paramètres du tournoi</h1>

        @include('gestion._menu')

        {{-- Rempli par resources/js/gestion/tournoi.js --}}
        <div data-vue="gestion-tournoi">
            <p class="text-slate-400">Chargement…</p>
        </div>
    </div>
@endsection
