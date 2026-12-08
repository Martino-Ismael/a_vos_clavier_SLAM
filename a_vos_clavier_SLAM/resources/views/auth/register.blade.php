@extends('layouts.app')

@section('title', 'Inscription')

@section('content')
    <div class="mx-auto mt-16 max-w-md rounded-xl border border-white/10 bg-slate-900 p-8">
        <h1 class="mb-6 text-3xl font-bold">Inscription</h1>

        {{-- Envoyé en JSON à l'API (POST /api/register) par resources/js/auth.js --}}
        <form method="POST" action="/api/register" data-api="/api/register" data-redirect="{{ route('accueil') }}"
              class="flex flex-col gap-4">
            @csrf

            <p data-erreur="general" hidden class="rounded-md bg-red-500/10 px-4 py-2 text-sm text-red-400"></p>

            <div>
                <label for="name" class="mb-1 block text-sm">Nom</label>
                <input id="name" name="name" type="text" autocomplete="name" required maxlength="255" autofocus
                       class="w-full rounded-md border border-green-500/60 bg-black px-3 py-2 focus:border-green-400 focus:outline-none">
                <p data-erreur="name" hidden class="mt-1 text-sm text-red-400"></p>
            </div>

            <div>
                <label for="email" class="mb-1 block text-sm">E-mail</label>
                <input id="email" name="email" type="email" autocomplete="email" required maxlength="255"
                       class="w-full rounded-md border border-green-500/60 bg-black px-3 py-2 focus:border-green-400 focus:outline-none">
                <p data-erreur="email" hidden class="mt-1 text-sm text-red-400"></p>
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm">Mot de passe</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" maxlength="48"
                       aria-describedby="aide-password"
                       class="w-full rounded-md border border-green-500/60 bg-black px-3 py-2 focus:border-green-400 focus:outline-none">
                <p id="aide-password" class="mt-1 text-xs text-slate-400">Entre 8 et 48 caractères.</p>
                <p data-erreur="password" hidden class="mt-1 text-sm text-red-400"></p>
            </div>

            <button type="submit" class="mt-2 rounded-md bg-green-500 px-4 py-2 font-semibold text-black hover:bg-green-400 disabled:opacity-50">
                Créer mon compte
            </button>
        </form>

        <p class="mt-6 text-sm text-slate-400">
            Déjà un compte ?
            <a href="{{ route('login') }}" class="text-green-400 hover:underline">Connexion</a>
        </p>
    </div>
@endsection
