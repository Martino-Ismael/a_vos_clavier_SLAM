@extends('layouts.app')

@section('title', 'Connexion')

@section('content')
    <div class="mx-auto mt-16 max-w-md rounded-xl border border-white/10 bg-slate-900 p-8">
        <h1 class="mb-6 text-3xl font-bold">Connexion</h1>

        {{--
            resources/js/auth.js envoie ce formulaire en JSON à l'API (POST /api/login).
            method, action et @csrf ne servent que si le JavaScript n'est pas chargé :
            le mot de passe ne part alors jamais dans l'URL.
        --}}
        <form method="POST" action="/api/login" data-api="/api/login" data-redirect="{{ route('accueil') }}"
              data-message-refus="E-mail ou mot de passe incorrect." class="flex flex-col gap-4">
            @csrf

            <p data-erreur="general" hidden class="rounded-md bg-red-500/10 px-4 py-2 text-sm text-red-400"></p>

            <div>
                <label for="email" class="mb-1 block text-sm">E-mail</label>
                <input id="email" name="email" type="email" autocomplete="email" required autofocus
                       class="w-full rounded-md border border-green-500/60 bg-black px-3 py-2 focus:border-green-400 focus:outline-none">
                <p data-erreur="email" hidden class="mt-1 text-sm text-red-400"></p>
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm">Mot de passe</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required
                       class="w-full rounded-md border border-green-500/60 bg-black px-3 py-2 focus:border-green-400 focus:outline-none">
                <p data-erreur="password" hidden class="mt-1 text-sm text-red-400"></p>
            </div>

            <button type="submit" class="mt-2 rounded-md bg-green-500 px-4 py-2 font-semibold text-black hover:bg-green-400 disabled:opacity-50">
                Se connecter
            </button>
        </form>

        <p class="mt-6 text-sm text-slate-400">
            Pas encore de compte ?
            <a href="{{ route('register') }}" class="text-green-400 hover:underline">Inscription</a>
        </p>
    </div>
@endsection
