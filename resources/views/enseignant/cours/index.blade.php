@extends('layouts.app')
@section('title', 'Mes cours')
@php $champ = 'px-3 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-900 bg-white'; @endphp
@section('content')
<div class="space-y-6" x-data="{ chapitres: false }">
    <form method="GET" class="flex flex-wrap items-end gap-2">
        @if($annees->count() > 1)<select name="annee" aria-label="Année scolaire" class="{{ $champ }}">@foreach($annees as $a)<option value="{{ $a->id }}" @selected($a->id === $annee->id)>{{ $a->nom }}</option>@endforeach</select>@endif
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Titre ou description" aria-label="Rechercher un cours" class="{{ $champ }} flex-1 min-w-[12rem]">
        <select name="matiere" aria-label="Matière" class="{{ $champ }}"><option value="">Toutes les matières</option>@foreach($affectations->pluck('matiere')->unique('id') as $m)<option value="{{ $m->id }}" @selected(request('matiere') == $m->id)>{{ $m->nom }}</option>@endforeach</select>
        <select name="classe" aria-label="Classe" class="{{ $champ }}"><option value="">Toutes les classes</option>@foreach($affectations->pluck('classe')->unique('id') as $c)<option value="{{ $c->id }}" @selected(request('classe') == $c->id)>{{ $c->nom }}</option>@endforeach</select>
        <button class="px-4 py-2.5 text-sm font-semibold border border-blue-900 text-blue-900 bg-white rounded-lg hover:bg-blue-50">Filtrer</button>
        <a href="{{ route('enseignant.cours.create') }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">+ Nouveau cours</a>
    </form>

    <section class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left text-gray-800">
            <thead class="bg-gray-50 text-xs uppercase text-gray-700"><tr><th class="px-4 py-3">Cours</th><th class="px-4 py-3">Matière</th><th class="px-4 py-3">Classes</th><th class="px-4 py-3">État</th><th class="px-4 py-3 text-right">Lecteurs</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($cours as $c)
                    <tr>
                        <td class="px-4 py-3"><a href="{{ route('enseignant.cours.show', $c) }}" class="font-semibold text-blue-900 hover:underline">{{ $c->titre }}</a>
                            <p class="text-xs text-gray-600">{{ collect([$c->chapitre?->titre, $c->periode, $c->taille_lisible])->filter()->implode(', ') }}</p></td>
                        <td class="px-4 py-3">{{ $c->matiere->nom }}</td>
                        <td class="px-4 py-3">{{ $c->classes->pluck('nom')->implode(', ') }}</td>
                        <td class="px-4 py-3">@include('enseignant.cours._etat')</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $c->lecteurs }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-gray-700">{{ request()->hasAny(['q', 'matiere', 'classe']) ? 'Aucun cours ne correspond à cette recherche.' : 'Aucun cours pour cette année. Déposez votre premier support PDF.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
    {{ $cours->links() }}

    @if($chapitres->isNotEmpty())
        <section class="bg-white rounded-xl border border-gray-200 shadow-sm">
            <button type="button" @click="chapitres = !chapitres" :aria-expanded="chapitres" class="w-full px-5 py-4 text-left text-base font-bold text-gray-900">Ordre et titres des chapitres ({{ $chapitres->count() }})</button>
            <form x-show="chapitres" x-cloak method="POST" action="{{ route('enseignant.cours.chapitres') }}" class="px-5 pb-5 space-y-3">
                @csrf @method('PUT')
                @foreach($chapitres->groupBy('matiere_id') as $groupe)
                    <p class="text-sm font-semibold text-gray-700">{{ $groupe[0]->matiere->nom }}</p>
                    @foreach($groupe as $ch)
                        <div class="flex gap-2">
                            <input type="number" name="chapitres[{{ $ch->id }}][ordre]" value="{{ $ch->ordre }}" min="1" max="999" required aria-label="Ordre de {{ $ch->titre }}" class="{{ $champ }} w-20">
                            <input name="chapitres[{{ $ch->id }}][titre]" value="{{ $ch->titre }}" maxlength="150" required aria-label="Titre du chapitre" class="{{ $champ }} flex-1 min-w-0">
                        </div>
                    @endforeach
                @endforeach
                <button class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">Enregistrer les chapitres</button>
            </form>
        </section>
    @endif
</div>
@endsection
