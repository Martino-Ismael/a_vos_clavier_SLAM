{{-- Sous-menu des pages de gestion --}}
<nav class="mb-8 flex flex-wrap gap-2 text-sm" aria-label="Gestion">
    @foreach ([
        'gestion.tournoi' => 'Paramètres du tournoi',
        'gestion.equipes' => 'Équipes et joueurs',
        'gestion.equipes.creer' => 'Nouvelle équipe',
    ] as $route => $libelle)
        <a href="{{ route($route) }}"
           @class([
               'rounded-md px-4 py-2',
               'bg-green-500 font-medium text-black' => request()->routeIs($route),
               'bg-slate-800 hover:bg-slate-700' => ! request()->routeIs($route),
           ])
           @if (request()->routeIs($route)) aria-current="page" @endif>{{ $libelle }}</a>
    @endforeach
</nav>
