@extends('layouts.app')
@section('title', 'Suivi des appels')

@php
    $etats = [
        'fait' => ['vert', 'Appel fait'],
        'manquant' => ['rouge', 'Appel manquant'],
        'en_cours' => ['orange', 'Cours en cours'],
        'a_venir' => ['gris', 'À venir'],
    ];
@endphp

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="max-w-2xl text-sm text-gray-700 dark:text-gray-300">Les cours prévus à l'emploi du temps, et pour chacun l'appel fait par l'enseignant (sur le site ou l'application) ou par l'administration.</p>
        <form method="GET" class="flex items-center gap-2">
            <a href="{{ route('admin.appels.index', ['date' => $jour->copy()->subDay()->toDateString()]) }}" class="{{ \App\Support\Ui::bouton('secondaire', 'petit') }}" aria-label="Jour précédent">‹</a>
            <input type="date" name="date" value="{{ $jour->toDateString() }}" onchange="this.form.submit()" aria-label="Jour" class="{{ \App\Support\Ui::CHAMP }} w-auto">
            <a href="{{ route('admin.appels.index', ['date' => $jour->copy()->addDay()->toDateString()]) }}" class="{{ \App\Support\Ui::bouton('secondaire', 'petit') }}" aria-label="Jour suivant">›</a>
            @unless ($jour->isToday())<a href="{{ route('admin.appels.index') }}" class="{{ \App\Support\Ui::bouton('discret', 'petit') }}">Aujourd'hui</a>@endunless
        </form>
    </div>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.stat libelle="Appels faits" :valeur="$compte['fait']" />
        <x-ui.stat libelle="Appels manquants" :valeur="$compte['manquant']" :accent="$compte['manquant'] > 0" />
        <x-ui.stat libelle="En cours" :valeur="$compte['en_cours']" />
        <x-ui.stat libelle="À venir" :valeur="$compte['a_venir']" />
    </div>

    <x-ui.carte :titre="ucfirst($jour->locale('fr')->isoFormat('dddd D MMMM YYYY'))" serre>
        @if ($cours->isEmpty())
            <x-ui.vide titre="Aucun cours à l'emploi du temps ce jour-là" texte="Le suivi s'appuie sur l'emploi du temps des classes. Les appels faits ce jour-là apparaissent plus bas." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-gray-800">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-600 dark:bg-white/5"><tr>
                        <th class="px-5 py-3">Heure</th><th class="px-5 py-3">Classe</th><th class="px-5 py-3">Matière</th><th class="px-5 py-3">Enseignant</th><th class="px-5 py-3">Appel</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($cours as $l)
                            @php [$couleur, $libelle] = $etats[$l['etat']]; $a = $l['appel']; @endphp
                            <tr>
                                <td class="whitespace-nowrap px-5 py-3 tabular-nums">{{ $l['debut'] }}–{{ $l['fin'] }}</td>
                                <td class="px-5 py-3 font-medium text-gray-900">{{ $l['cours']->classe->nom }}</td>
                                <td class="px-5 py-3">{{ $l['cours']->matiere?->nom ?? '—' }}</td>
                                <td class="px-5 py-3">{{ $l['cours']->enseignant ? trim($l['cours']->enseignant->prenom . ' ' . $l['cours']->enseignant->nom) : '—' }}</td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :couleur="$couleur">{{ $libelle }}</x-ui.badge>
                                    @if ($a)
                                        <span class="ml-2 text-gray-600">{{ $a->absents ? $a->absents . ' absent(s)' : 'tous présents' }}, à {{ $a->updated_at->format('H:i') }}@if ($a->auteur) par {{ $a->auteur->name }}@endif</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.carte>

    @if ($autres->isNotEmpty())
        <x-ui.carte titre="Autres appels de ce jour" sous-titre="Faits pour un créneau qui n'est pas à l'emploi du temps" serre>
            <ul class="divide-y divide-gray-100 px-5 pb-3 text-sm dark:divide-white/5">
                @foreach ($autres as $a)
                    <li class="flex flex-wrap justify-between gap-2 py-2.5">
                        <span><span class="font-medium text-gray-900">{{ $a->classe?->nom }}, {{ $a->matiere?->nom ?? 'toute la journée' }}</span> <span class="text-gray-600">· {{ $a->heure('heure_debut') }}–{{ $a->heure('heure_fin') }}@if ($a->auteur), par {{ $a->auteur->name }}@endif</span></span>
                        <span class="{{ $a->absents ? 'text-red-700 dark:text-red-400' : 'text-green-700 dark:text-green-400' }}">{{ $a->absents ? $a->absents . ' absent(s)' : 'Tous présents' }}</span>
                    </li>
                @endforeach
            </ul>
        </x-ui.carte>
    @endif
</div>
@endsection
