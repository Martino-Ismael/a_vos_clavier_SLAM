@extends('layouts.app')

@section('title', 'Bracket')

@section('content')
    {{-- Rempli par resources/js/tournoi/bracket.js, rafraîchi toutes les 5 secondes --}}
    <div class="mx-auto max-w-7xl pt-8" data-vue="bracket">
        <p class="text-slate-400">Chargement du bracket…</p>
    </div>
@endsection
