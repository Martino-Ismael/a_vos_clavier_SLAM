@extends('layouts.app')

@section('title', 'Nouvelle équipe')

@section('content')
    <div class="mx-auto max-w-5xl pt-8">
        <h1 class="mb-6 text-3xl font-bold">Nouvelle équipe</h1>

        @include('gestion._menu')

        <div class="max-w-lg rounded-xl border border-white/10 bg-slate-900 p-8">
            {{-- Envoyé à l'API par resources/js/gestion/equipe-creer.js --}}
            <form data-vue="creer-equipe" class="flex flex-col gap-4">
                <p data-compteur class="text-sm text-slate-400"></p>

                <p data-message hidden role="status"></p>

                <div>
                    <label for="nom" class="mb-1 block text-sm">Nom de l'équipe</label>
                    <input id="nom" name="nom" type="text" required maxlength="255" autofocus
                           class="w-full rounded-md border border-green-500/60 bg-black px-3 py-2 focus:border-green-400 focus:outline-none">
                </div>

                <div>
                    <label for="url_image" class="mb-1 block text-sm">URL de l'image</label>
                    <input id="url_image" name="url_image" type="text" required maxlength="255"
                           placeholder="https://… ou images/equipes/mon-equipe.png" aria-describedby="aide-image"
                           class="w-full rounded-md border border-green-500/60 bg-black px-3 py-2 focus:border-green-400 focus:outline-none">
                    <p id="aide-image" class="mt-1 text-xs text-slate-400">Le logo de l'équipe, affiché dans le bracket et les scores.</p>
                </div>

                <button type="submit" class="mt-2 rounded-md bg-green-500 px-4 py-2 font-semibold text-black hover:bg-green-400 disabled:opacity-50">
                    Inscrire l'équipe
                </button>
            </form>
        </div>
    </div>
@endsection
