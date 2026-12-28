@extends('layouts.app')

@php
    use App\Support\Ui;
    $classe = $classes->firstWhere('id', $classeId);
    $pret = $classeId && $anneeScolaireId;
    $plusAbsent = $pret ? max(1, collect($absencesParEleve)->max('total') ?? 1) : 1;
@endphp

@section('title', 'Absences par classe')
@section('sous-titre', 'Le bilan de chaque élève d\'une classe sur l\'année.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.absences.index')">Toutes les absences</x-ui.bouton>
    <x-ui.bouton :href="route('admin.presences_rapides.create', array_filter(['classe_id' => $classeId]))">Faire l'appel</x-ui.bouton>
@endsection

@section('content')
<form method="GET" class="{{ Ui::CARTE }} mb-6 grid grid-cols-1 gap-4 p-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
    <x-ui.champ label="Classe" nom="classe_id">
        <select id="classe_id" name="classe_id" class="{{ Ui::CHAMP }}" onchange="this.form.submit()"><option value="">Choisir…</option>
            @foreach($classes as $c)<option value="{{ $c->id }}" @selected($classeId == $c->id)>{{ $c->nom }}</option>@endforeach
        </select>
    </x-ui.champ>
    <x-ui.champ label="Année scolaire" nom="annee_scolaire_id">
        <select id="annee_scolaire_id" name="annee_scolaire_id" class="{{ Ui::CHAMP }}" onchange="this.form.submit()">
            @foreach($anneeScolaires as $a)<option value="{{ $a->id }}" @selected($anneeScolaireId == $a->id)>{{ $a->nom }}{{ $a->active ? ' (active)' : '' }}</option>@endforeach
        </select>
    </x-ui.champ>
    <noscript><x-ui.bouton type="submit">Afficher</x-ui.bouton></noscript>
</form>

@if(! $pret)
    <x-ui.carte><x-ui.vide titre="Choisissez une classe" texte="Vous verrez le nombre d'absences de chaque élève, justifiées ou non." /></x-ui.carte>
@elseif($eleves->isEmpty())
    <x-ui.carte><x-ui.vide titre="Aucun élève inscrit" texte="Cette classe n'a pas d'élève inscrit pour cette année." /></x-ui.carte>
@else
    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.stat libelle="Élèves" :valeur="$stats['total_eleves']" />
        <x-ui.stat libelle="Absences" :valeur="$stats['total_absences']" />
        <x-ui.stat libelle="Par élève" :valeur="str_replace('.', ',', (string) $stats['moyenne_par_eleve'])" aide="en moyenne" />
        <x-ui.stat libelle="Justifiées" :valeur="round($stats['taux_justification']) . ' %'" />
    </div>

    <x-ui.tableau>
        <x-slot:outils><h2 class="text-base font-semibold text-gray-900 dark:text-white">{{ $classe?->nom }}</h2></x-slot:outils>
        <x-slot:tete>
            <th class="{{ Ui::TH }}">Élève</th>
            <th class="{{ Ui::TH }} w-1/3 hidden md:table-cell"><span class="sr-only">Répartition</span></th>
            <th class="{{ Ui::TH }} text-right">Absences</th>
            <th class="{{ Ui::TH }} text-right">Non justifiées</th>
            <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
        </x-slot:tete>
        @foreach($eleves->sortByDesc(fn ($e) => $absencesParEleve[$e->id]['total'] ?? 0) as $eleve)
            @php $c = $absencesParEleve[$eleve->id]; @endphp
            <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                <td class="{{ Ui::TD }}">
                    <a href="{{ route('admin.absences.byEleve', $eleve) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $eleve->nom }} {{ $eleve->prenom }}</a>
                    <p class="text-xs text-gray-500">{{ $eleve->matricule }}</p>
                </td>
                <td class="{{ Ui::TD }} hidden md:table-cell">
                    @if($c['total'])
                        <div class="flex h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10" style="width: {{ round($c['total'] * 100 / $plusAbsent) }}%" title="{{ $c['justifiees'] }} justifiée(s), {{ $c['non_justifiees'] }} non justifiée(s)">
                            <div class="bg-emerald-500" style="width: {{ $c['justifiees'] * 100 / $c['total'] }}%"></div>
                            <div class="bg-amber-500" style="width: {{ $c['non_justifiees'] * 100 / $c['total'] }}%"></div>
                        </div>
                    @endif
                </td>
                <td class="{{ Ui::TD }} text-right tabular-nums">{{ $c['total'] ?: '—' }}</td>
                <td class="{{ Ui::TD }} text-right tabular-nums">@if($c['non_justifiees'])<x-ui.badge couleur="orange">{{ $c['non_justifiees'] }}</x-ui.badge>@else<span class="text-gray-400">—</span>@endif</td>
                <td class="{{ Ui::TD }} text-right"><x-ui.action :href="route('admin.absences.byEleve', $eleve)" icone="absences" titre="Voir ses absences" /></td>
            </tr>
        @endforeach
    </x-ui.tableau>
    <p class="mt-3 flex items-center gap-4 text-xs text-gray-500">
        <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>justifiées</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-amber-500"></span>non justifiées</span>
    </p>
@endif
@endsection
