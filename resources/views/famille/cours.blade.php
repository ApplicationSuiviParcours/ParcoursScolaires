@extends('layouts.app')
@section('title', 'Cours')
@php $champ = 'px-3 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-900 bg-white'; @endphp
@section('content')
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-5xl mx-auto space-y-6">
    @if(auth()->user()->isParent())<h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">{{ $eleve->nom_complet }}</h2>@endif
    @if($total)
        <form method="GET" class="flex flex-wrap items-end gap-2">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Rechercher un cours" aria-label="Rechercher un cours" class="{{ $champ }} flex-1 min-w-[12rem]">
            <select name="matiere" aria-label="Matière" class="{{ $champ }}"><option value="">Toutes les matières</option>@foreach($matieres as $m)<option value="{{ $m->id }}" @selected(request('matiere') == $m->id)>{{ $m->nom }}</option>@endforeach</select>
            @if($chapitres->isNotEmpty())<select name="chapitre" aria-label="Chapitre" class="{{ $champ }}"><option value="">Tous les chapitres</option>@foreach($chapitres as $ch)<option value="{{ $ch->id }}" @selected(request('chapitre') == $ch->id)>{{ $ch->titre }}</option>@endforeach</select>@endif
            <select name="periode" aria-label="Période" class="{{ $champ }}"><option value="">Toute l'année</option>@foreach(\App\Models\Etablissement::courant()->periodes() as $p)<option @selected(request('periode') === $p)>{{ $p }}</option>@endforeach</select>
            <button class="px-4 py-2.5 text-sm font-semibold bg-blue-900 text-white rounded-lg hover:bg-blue-800">Rechercher</button>
        </form>
    @endif
    @forelse($cours as $matiere => $liste)
        <section class="bg-white rounded-xl border border-gray-200 shadow-sm">
            <h2 class="px-5 py-4 text-base font-bold text-gray-900 border-b border-gray-200">{{ $matiere }}</h2>
            <ul class="divide-y divide-gray-100 text-sm text-gray-800">
                @foreach($liste as $c)
                    <li class="px-5 py-4 flex flex-col sm:flex-row sm:items-center gap-3">
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-gray-900 break-words">{{ $c->titre }}</p>
                            <p class="text-xs text-gray-600">{{ collect([$c->chapitre?->titre, $c->periode, trim("{$c->enseignant->prenom} {$c->enseignant->nom}"), $c->publie_le->format('d/m/Y'), $c->taille_lisible])->filter()->implode(', ') }}</p>
                            @if($c->description)<p class="mt-1 whitespace-pre-line break-words">{{ $c->description }}</p>@endif
                        </div>
                        <div class="flex gap-2 shrink-0">
                            <a href="{{ route('cours.fichier', $c->id) }}" target="_blank" class="px-4 py-2 font-semibold bg-blue-900 text-white rounded-lg hover:bg-blue-800">Lire</a>
                            <a href="{{ route('cours.fichier', ['cours' => $c->id, 'telecharger' => 1]) }}" class="px-4 py-2 font-semibold border border-blue-900 text-blue-900 rounded-lg hover:bg-blue-50">Télécharger</a>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @empty
        <p class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 text-sm text-gray-700">{{ $total ? 'Aucun cours ne correspond à cette recherche.' : 'Aucun cours n\'a encore été publié pour cette classe.' }}</p>
    @endforelse
</div>
@endsection
