@extends('layouts.app')

@php
    use App\Support\Ui;
    $nomDe = fn ($liste, $id) => optional($liste->firstWhere('id', $id))->nom;
    $actifs = [
        'search' => request('search') ? 'Recherche : « ' . request('search') . ' »' : null,
        'justifiee' => ['oui' => 'Justifiées', 'non' => 'Non justifiées'][request('justifiee')] ?? null,
        'classe_id' => request('classe_id') ? 'Classe : ' . $nomDe($classes, request('classe_id')) : null,
        'matiere_id' => request('matiere_id') ? 'Matière : ' . $nomDe($matieres, request('matiere_id')) : null,
        'annee_scolaire_id' => request('annee_scolaire_id') ? 'Année : ' . $nomDe($anneeScolaires, request('annee_scolaire_id')) : null,
        'date_debut' => request('date_debut') ? 'Depuis le ' . \Illuminate\Support\Carbon::parse(request('date_debut'))->format('d/m/Y') : null,
        'date_fin' => request('date_fin') ? 'Jusqu\'au ' . \Illuminate\Support\Carbon::parse(request('date_fin'))->format('d/m/Y') : null,
        'eleve_id' => request('eleve_id') ? 'Un élève' : null,
    ];
    $heure = fn ($h) => $h ? \Illuminate\Support\Carbon::parse($h)->format('H:i') : null;
@endphp

@section('title', 'Absences')
@section('sous-titre', 'Les absences relevées par les enseignants et l\'administration. Les parents sont prévenus à chaque absence.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.absences.byClasse')">Par classe</x-ui.bouton>
    <x-ui.bouton genre="secondaire" :href="route('admin.presences_rapides.create')">Faire l'appel</x-ui.bouton>
    <x-ui.bouton icone="plus" :href="route('admin.absences.create')">Nouvelle absence</x-ui.bouton>
@endsection

@section('content')
<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-ui.stat libelle="Aujourd'hui" :valeur="$stats['aujourd_hui']" />
    <x-ui.stat libelle="Ce mois-ci" :valeur="$stats['ce_mois']" />
    <a href="{{ request()->fullUrlWithQuery(['justifiee' => 'non', 'page' => null]) }}" class="block rounded-xl"><x-ui.stat libelle="Non justifiées" :valeur="$stats['non_justifiees']" aide="toutes années" /></a>
    <x-ui.stat libelle="Taux de justification" :valeur="$stats['total'] ? round($stats['justifiees'] * 100 / $stats['total']) . ' %' : '—'" :aide="$stats['total'] . ' absence(s) en tout'" />
</div>

<x-ui.tableau :liste="$absences" :actifs="$actifs">
    <x-slot:outils>
        <x-ui.recherche texte="Nom ou matricule de l'élève…" />
        @if(request('eleve_id'))<input type="hidden" name="eleve_id" value="{{ request('eleve_id') }}">@endif
        <x-ui.filtres :actifs="count(array_filter(array_diff_key($actifs, ['search' => 1, 'eleve_id' => 1])))">
            <x-ui.champ label="Statut" nom="justifiee">
                <select id="justifiee" name="justifiee" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>
                    <option value="non" @selected(request('justifiee') === 'non')>Non justifiées</option><option value="oui" @selected(request('justifiee') === 'oui')>Justifiées</option>
                </select>
            </x-ui.champ>
            <div class="grid grid-cols-2 gap-3">
                <x-ui.champ label="Classe" nom="classe_id">
                    <select id="classe_id" name="classe_id" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>
                        @foreach($classes as $c)<option value="{{ $c->id }}" @selected(request('classe_id') == $c->id)>{{ $c->nom }}</option>@endforeach
                    </select>
                </x-ui.champ>
                <x-ui.champ label="Matière" nom="matiere_id">
                    <select id="matiere_id" name="matiere_id" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>
                        @foreach($matieres as $m)<option value="{{ $m->id }}" @selected(request('matiere_id') == $m->id)>{{ $m->nom }}</option>@endforeach
                    </select>
                </x-ui.champ>
                <x-ui.champ label="Du" nom="date_debut"><input id="date_debut" type="date" name="date_debut" value="{{ request('date_debut') }}" class="{{ Ui::CHAMP }}"></x-ui.champ>
                <x-ui.champ label="Au" nom="date_fin"><input id="date_fin" type="date" name="date_fin" value="{{ request('date_fin') }}" class="{{ Ui::CHAMP }}"></x-ui.champ>
            </div>
            <x-ui.champ label="Année scolaire" nom="annee_scolaire_id">
                <select id="annee_scolaire_id" name="annee_scolaire_id" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>
                    @foreach($anneeScolaires as $a)<option value="{{ $a->id }}" @selected(request('annee_scolaire_id') == $a->id)>{{ $a->nom }}{{ $a->active ? ' (active)' : '' }}</option>@endforeach
                </select>
            </x-ui.champ>
        </x-ui.filtres>
    </x-slot:outils>

    <x-slot:tete>
        <th class="{{ Ui::TH }}">Élève</th>
        <th class="{{ Ui::TH }}">Date</th>
        <th class="{{ Ui::TH }} hidden md:table-cell">Matière</th>
        <th class="{{ Ui::TH }} hidden lg:table-cell">Motif</th>
        <th class="{{ Ui::TH }}">Statut</th>
        <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
    </x-slot:tete>

    @foreach($absences as $absence)
        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
            <td class="{{ Ui::TD }}">
                @if($absence->eleve)
                    <a href="{{ route('admin.absences.byEleve', $absence->eleve) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $absence->eleve->nom }} {{ $absence->eleve->prenom }}</a>
                    <p class="text-xs text-gray-500">{{ $absence->eleve->matricule }}</p>
                @else — @endif
            </td>
            <td class="{{ Ui::TD }} whitespace-nowrap">
                {{ $absence->date_absence?->format('d/m/Y') }}
                @if($heure($absence->heure_debut))<p class="text-xs text-gray-500">{{ $heure($absence->heure_debut) }}{{ $heure($absence->heure_fin) ? ' – ' . $heure($absence->heure_fin) : '' }}</p>@endif
            </td>
            <td class="{{ Ui::TD }} hidden md:table-cell">{{ $absence->matiere?->nom ?? 'Matière non précisée' }}</td>
            <td class="{{ Ui::TD }} hidden max-w-xs truncate lg:table-cell" title="{{ $absence->motif }}">{{ $absence->motif ?: '—' }}</td>
            <td class="{{ Ui::TD }}">@if($absence->justifiee)<x-ui.badge couleur="vert">Justifiée</x-ui.badge>@else<x-ui.badge couleur="orange">Non justifiée</x-ui.badge>@endif</td>
            <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                @unless($absence->justifiee)<x-ui.action :href="route('admin.absences.edit', $absence) . '#justification'" icone="justifier" titre="Justifier" />@endunless
                <x-ui.action :href="route('admin.absences.edit', $absence)" icone="modifier" titre="Modifier" />
                <form method="POST" action="{{ route('admin.absences.destroy', $absence) }}" class="inline" onsubmit="return confirm('Supprimer cette absence ?')">
                    @csrf @method('DELETE') <x-ui.action type="submit" icone="supprimer" titre="Supprimer" danger />
                </form>
            </td>
        </tr>
    @endforeach

    <x-slot:vide>
        <x-ui.vide :titre="array_filter($actifs) ? 'Aucune absence ne correspond' : 'Aucune absence'" :texte="array_filter($actifs) ? 'Retirez un filtre.' : 'Les absences apparaissent ici dès que l\'appel est fait.'" />
    </x-slot:vide>
</x-ui.tableau>
@endsection
