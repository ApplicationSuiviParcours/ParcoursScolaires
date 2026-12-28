@extends('layouts.app')
@section('title', "Faire l'appel")

@php $champ = \App\Support\Ui::CHAMP; @endphp

@section('content')
<div class="max-w-4xl space-y-6">
    @if ($affectations->isEmpty())
        <x-ui.carte><x-ui.vide titre="Aucune classe ne vous est confiée cette année" texte="Contactez l'administration pour être affecté(e) à vos classes." /></x-ui.carte>
    @else
        <form method="GET" action="{{ route('enseignant.appel.create') }}" class="{{ \App\Support\Ui::CARTE }} grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_1fr_auto] lg:items-end">
            <div>
                <label for="affectation" class="mb-1 block text-sm font-semibold text-gray-700">Classe et matière</label>
                <select id="affectation" name="affectation" class="{{ $champ }}" onchange="this.form.submit()">
                    @foreach ($affectations as $a)
                        <option value="{{ $a->id }}" @selected($choisie?->id === $a->id)>{{ $a->classe->nom }}, {{ $a->matiere->nom }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="date" class="mb-1 block text-sm font-semibold text-gray-700">Jour</label>
                <input id="date" name="date" type="date" value="{{ $date->toDateString() }}" min="{{ $premierJour }}" max="{{ today()->toDateString() }}" class="{{ $champ }}" onchange="this.form.submit()">
            </div>
            <div>
                <label for="debut" class="mb-1 block text-sm font-semibold text-gray-700">De</label>
                <input id="debut" name="debut" type="time" value="{{ $debut }}" class="{{ $champ }}">
            </div>
            <div>
                <label for="fin" class="mb-1 block text-sm font-semibold text-gray-700">À</label>
                <input id="fin" name="fin" type="time" value="{{ $fin }}" class="{{ $champ }}">
            </div>
            <button class="{{ \App\Support\Ui::bouton('secondaire') }}">Afficher</button>
        </form>

        <form method="POST" action="{{ route('enseignant.appel.store') }}" class="{{ \App\Support\Ui::CARTE }}"
              x-data="{ absents: @js($absents->values()), total: {{ $eleves->count() }} }">
            @csrf
            <input type="hidden" name="affectation" value="{{ $choisie->id }}">
            <input type="hidden" name="date" value="{{ $date->toDateString() }}">
            <input type="hidden" name="heure_debut" value="{{ $debut }}">
            <input type="hidden" name="heure_fin" value="{{ $fin }}">

            <header class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-200 px-5 py-4 dark:border-white/10">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">{{ $choisie->classe->nom }}, {{ $choisie->matiere->nom }}</h2>
                    <p class="text-sm text-gray-600">{{ ucfirst($date->locale('fr')->isoFormat('dddd D MMMM')) }}, de {{ $debut }} à {{ $fin }}</p>
                </div>
                @if ($fait)
                    <x-ui.badge couleur="vert">Appel fait à {{ $fait->updated_at->format('H:i') }}</x-ui.badge>
                @else
                    <x-ui.badge couleur="orange">Appel pas encore fait</x-ui.badge>
                @endif
            </header>

            @error('heure_fin')<p class="px-5 pt-3 text-sm text-red-600">{{ $message }}</p>@enderror
            @error('date')<p class="px-5 pt-3 text-sm text-red-600">{{ $message }}</p>@enderror

            @if ($eleves->isEmpty())
                <x-ui.vide titre="Aucun élève inscrit dans cette classe" />
            @else
                <p class="px-5 pt-4 text-sm text-gray-700">Cochez seulement les <strong>absents</strong>. Si tout le monde est là, enregistrez sans rien cocher.</p>
                <ul class="mt-2 divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($eleves as $eleve)
                        <li>
                            <label class="flex cursor-pointer items-center gap-4 px-5 py-3 hover:bg-gray-50 dark:hover:bg-white/[0.03]"
                                   :class="absents.includes({{ $eleve->id }}) && 'bg-red-50 dark:bg-red-500/10'">
                                <input type="checkbox" name="absents[]" value="{{ $eleve->id }}" x-model.number="absents"
                                       class="h-5 w-5 rounded border-gray-300 text-red-600 focus:ring-red-500">
                                <span class="min-w-0 flex-1">
                                    <span class="block font-medium text-gray-900">{{ \Illuminate\Support\Str::upper($eleve->nom) }} {{ $eleve->prenom }}</span>
                                    <span class="block text-xs text-gray-500">{{ $eleve->matricule }}</span>
                                </span>
                                <span x-show="absents.includes({{ $eleve->id }})" x-cloak class="text-sm font-semibold text-red-700 dark:text-red-400">Absent(e)</span>
                            </label>
                        </li>
                    @endforeach
                </ul>
                <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 px-5 py-4 dark:border-white/10">
                    <p class="text-sm text-gray-700">
                        <span x-text="total - absents.length"></span> présent(s),
                        <strong class="text-red-700 dark:text-red-400" x-text="absents.length"></strong> absent(s)
                    </p>
                    <button class="{{ \App\Support\Ui::bouton() }}" x-text="absents.length ? 'Enregistrer l\'appel' : 'Enregistrer : tout le monde est présent'">Enregistrer l'appel</button>
                </footer>
            @endif
        </form>

        <p class="text-sm text-gray-600">Les parents des absents sont prévenus. Pour corriger un appel, refaites-le pour le même créneau : un élève décoché n'est plus compté absent. Vous pouvez rattraper l'appel des {{ \App\Services\AppelService::JOURS_RATTRAPAGE }} derniers jours.</p>

        @if ($recents->isNotEmpty())
            <x-ui.carte titre="Mes derniers appels" serre>
                <ul class="divide-y divide-gray-100 px-5 pb-3 text-sm dark:divide-white/5">
                    @foreach ($recents as $r)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                            <span><span class="font-medium text-gray-900">{{ $r->classe?->nom }}, {{ $r->matiere?->nom }}</span>
                                <span class="text-gray-600">· {{ $r->date->format('d/m') }}, {{ $r->heure('heure_debut') }}–{{ $r->heure('heure_fin') }}</span></span>
                            <span class="{{ $r->absents ? 'text-red-700 dark:text-red-400' : 'text-green-700 dark:text-green-400' }}">{{ $r->absents ? $r->absents . ' absent(s)' : 'Tous présents' }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-ui.carte>
        @endif
    @endif
</div>
@endsection
