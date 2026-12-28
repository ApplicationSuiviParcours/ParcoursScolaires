@extends('layouts.app')

@php
    use App\Support\Ui;
    $filtre = collect(request()->only(['q', 'matiere', 'classe']))->filter()->isNotEmpty();
@endphp

@section('title', 'Mes cours')
@section('sous-titre', 'Vos supports en PDF, que les élèves et les parents lisent sur l\'application mobile' . ($annee ? ' · ' . $annee->nom : '') . '.')
@section('actions')
    <x-ui.bouton icone="plus" :href="route('enseignant.cours.create')">Nouveau cours</x-ui.bouton>
@endsection

@section('content')
<x-ui.carte serre>
    <form method="GET" class="grid grid-cols-1 gap-3 border-b border-gray-100 p-5 dark:border-white/10 sm:grid-cols-2 lg:flex lg:flex-wrap">
        @if($annees->count() > 1)
            <select name="annee" aria-label="Année scolaire" class="{{ Ui::CHAMP }} lg:w-auto" onchange="this.form.submit()">@foreach($annees as $a)<option value="{{ $a->id }}" @selected($a->id === $annee->id)>{{ $a->nom }}</option>@endforeach</select>
        @endif
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Titre ou description…" aria-label="Rechercher un cours" class="{{ Ui::CHAMP }} lg:w-auto lg:min-w-[14rem] lg:flex-1">
        <select name="matiere" aria-label="Matière" class="{{ Ui::CHAMP }} lg:w-auto" onchange="this.form.submit()"><option value="">Toutes les matières</option>@foreach($affectations->pluck('matiere')->unique('id') as $m)<option value="{{ $m->id }}" @selected(request('matiere') == $m->id)>{{ $m->nom }}</option>@endforeach</select>
        <select name="classe" aria-label="Classe" class="{{ Ui::CHAMP }} lg:w-auto" onchange="this.form.submit()"><option value="">Toutes les classes</option>@foreach($affectations->pluck('classe')->unique('id') as $c)<option value="{{ $c->id }}" @selected(request('classe') == $c->id)>{{ $c->nom }}</option>@endforeach</select>
        <div class="flex gap-2">
            <x-ui.bouton genre="secondaire" type="submit">Rechercher</x-ui.bouton>
            @if($filtre)<x-ui.bouton genre="discret" :href="route('enseignant.cours.index', $annees->count() > 1 ? ['annee' => $annee?->id] : [])">Effacer</x-ui.bouton>@endif
        </div>
    </form>

    @if($cours->isEmpty())
        <x-ui.vide :titre="$filtre ? 'Aucun cours ne correspond' : 'Aucun cours pour cette année'" :texte="$filtre ? 'Modifiez ou effacez la recherche.' : 'Déposez votre premier support PDF : vos élèves le liront sur leur téléphone.'">
            @unless($filtre)<x-ui.bouton icone="plus" :href="route('enseignant.cours.create')">Nouveau cours</x-ui.bouton>@endunless
        </x-ui.vide>
    @else
        <div class="overflow-x-auto">
            <table class="{{ Ui::TABLEAU }}">
                <thead class="{{ Ui::TETE }}"><tr>
                    <th class="{{ Ui::TH }}">Cours</th>
                    <th class="{{ Ui::TH }} hidden md:table-cell">Matière</th>
                    <th class="{{ Ui::TH }}">Classes</th>
                    <th class="{{ Ui::TH }}">État</th>
                    <th class="{{ Ui::TH }} text-right">Lecteurs</th>
                </tr></thead>
                <tbody class="{{ Ui::LIGNES }}">
                    @foreach($cours as $c)
                        <tr>
                            <td class="{{ Ui::TD }}">
                                <a href="{{ route('enseignant.cours.show', $c) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $c->titre }}</a>
                                <p class="text-xs text-gray-500">{{ collect([$c->chapitre?->titre, $c->periode, $c->taille_lisible])->filter()->implode(' · ') }}</p>
                            </td>
                            <td class="{{ Ui::TD }} hidden md:table-cell">{{ $c->matiere->nom }}</td>
                            <td class="{{ Ui::TD }}">{{ $c->classes->pluck('nom')->implode(', ') }}</td>
                            <td class="{{ Ui::TD }}">@include('enseignant.cours._etat')</td>
                            <td class="{{ Ui::TD }} text-right tabular-nums">{{ $c->lecteurs }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-pagination :liste="$cours" />
    @endif
</x-ui.carte>

@if($chapitres->isNotEmpty())
    <div x-data="{ ouvert: false }" class="{{ Ui::CARTE }} mt-6">
        <button type="button" @click="ouvert = !ouvert" :aria-expanded="ouvert" class="flex w-full items-center justify-between px-5 py-4 text-left">
            <span>
                <span class="block font-medium text-gray-900 dark:text-white">Ordre et titres des chapitres</span>
                <span class="block text-sm text-gray-500">{{ $chapitres->count() }} chapitre(s) · l'ordre est celui que voient les élèves</span>
            </span>
            <svg class="h-5 w-5 text-gray-400 transition-transform" :class="ouvert && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <form x-show="ouvert" x-cloak method="POST" action="{{ route('enseignant.cours.chapitres') }}" class="space-y-4 border-t border-gray-100 px-5 py-5 dark:border-white/10">
            @csrf @method('PUT')
            @foreach($chapitres->groupBy('matiere_id') as $groupe)
                <fieldset class="space-y-2">
                    <legend class="mb-1 text-sm font-medium text-gray-700 dark:text-gray-300">{{ $groupe[0]->matiere->nom }}</legend>
                    @foreach($groupe as $ch)
                        <div class="flex gap-2">
                            <input type="number" name="chapitres[{{ $ch->id }}][ordre]" value="{{ $ch->ordre }}" min="1" max="999" required aria-label="Ordre de {{ $ch->titre }}" class="{{ Ui::CHAMP }} w-20 text-center">
                            <input name="chapitres[{{ $ch->id }}][titre]" value="{{ $ch->titre }}" maxlength="150" required aria-label="Titre du chapitre" class="{{ Ui::CHAMP }} min-w-0 flex-1">
                        </div>
                    @endforeach
                </fieldset>
            @endforeach
            <div class="flex justify-end"><x-ui.bouton type="submit">Enregistrer les chapitres</x-ui.bouton></div>
        </form>
    </div>
@endif
@endsection
