<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        {{-- Jeton CSRF : resources/js/auth.js le joint aux requêtes POST vers l'API --}}
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title') · ACC Tournament</title>

        @fonts

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="min-h-screen bg-black text-white antialiased">
        {{-- Bandeau commun à toutes les pages (maquette ACC) --}}
        <header class="flex items-center justify-between px-6 py-4">
            <nav class="flex items-center gap-8 text-sm">
                <a href="{{ route('accueil') }}" class="flex items-center gap-2 font-medium text-green-500">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/>
                        <path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/>
                        <path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/>
                        <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>
                    </svg>
                    ACC Tournament
                </a>

                <a href="{{ route('scores.tournoi') }}" class="hover:text-green-400">Tournoi</a>
                <a href="{{ route('bracket') }}" class="hover:text-green-400">Bracket</a>

                {{-- À brancher quand ces pages existeront --}}
                <a href="#" class="hover:text-green-400">Leaderboard</a>
                <a href="#" class="hover:text-green-400">Planning</a>

                @auth
                    <a href="{{ route('dashboard') }}" class="hover:text-green-400">Mon équipe</a>
                @endauth

                @role('administrateur')
                    <a href="{{ route('admin.dashboard') }}" class="hover:text-green-400">Administration</a>
                @endrole
            </nav>

            <div class="flex items-center gap-4 text-sm">
                @guest
                    <a href="{{ route('login') }}" class="hover:text-green-400">Connexion</a>
                    <a href="{{ route('register') }}" class="rounded-md bg-green-500 px-4 py-2 font-medium text-black hover:bg-green-400">Inscription</a>
                @endguest

                @auth
                    <span>{{ auth()->user()->name }}</span>

                    @role('administrateur')
                        <span class="rounded-full border border-green-500 px-2 py-0.5 text-xs text-green-400">Admin</span>
                    @endrole

                    <button type="button" data-logout class="rounded-md border border-white/30 px-4 py-2 hover:border-green-400 disabled:opacity-50">
                        Se déconnecter
                    </button>
                @endauth
            </div>
        </header>

        <main class="px-6 pb-12">
            @yield('content')
        </main>
    </body>
</html>
