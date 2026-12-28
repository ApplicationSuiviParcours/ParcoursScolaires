@extends('layouts.app')

@php
    use App\Support\Ui;
    $ecole = \App\Models\Etablissement::courant();
    $max = $ecole->note_max ?: 20;
    $nombre = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',');
    $echelle = fn ($sur20) => $nombre($sur20 * $max / 20);
    $nomDe = fn ($liste, $id) => optional($liste->firstWhere('id', $id))->nom;
    $actifs = [
        'search' => request('search') ? 'Recherche : « ' . request('search') . ' »' : null,
        'annee_scolaire_id' => request('annee_scolaire_id') ? 'Année : ' . $nomDe($anneeScolaires, request('annee_scolaire_id')) : null,
        'classe_id' => request('classe_id') ? 'Classe : ' . $nomDe($classes, request('classe_id')) : null,
        'matiere_id' => request('matiere_id') ? 'Matière : ' . $nomDe($matieres, request('matiere_id')) : null,
        'type_evaluation' => request('type_evaluation') ? 'Type : ' . ($typesEvaluation[request('type_evaluation')] ?? request('type_evaluation')) : null,
        'note_min' => request()->filled('note_min') ? 'Note ≥ ' . request('note_min') . ' / 20' : null,
        'note_max' => request()->filled('note_max') ? 'Note ≤ ' . request('note_max') . ' / 20' : null,
        'date_debut' => request('date_debut') ? 'Depuis le ' . \Illuminate\Support\Carbon::parse(request('date_debut'))->format('d/m/Y') : null,
        'date_fin' => request('date_fin') ? 'Jusqu\'au ' . \Illuminate\Support\Carbon::parse(request('date_fin'))->format('d/m/Y') : null,
        'evaluation_id' => request('evaluation_id') ? 'Une évaluation' : null,
        'eleve_id' => request('eleve_id') ? 'Un élève' : null,
    ];
@endphp

@section('title', 'Notes')
@section('sous-titre', 'Toutes les notes saisies. Pour voir une classe entière, ouvrez le tableau par classe.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.notes.by-classe')">Tableau par classe</x-ui.bouton>
    <x-ui.bouton genre="secondaire" :href="route('admin.notes.import')">Importer</x-ui.bouton>
    <x-ui.bouton icone="plus" :href="route('admin.notes.create')">Saisir une note</x-ui.bouton>
@endsection

@section('content')
<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-ui.stat libelle="Notes" :valeur="$stats['total']" :aide="array_filter($actifs) ? 'avec les filtres' : null" />
    <x-ui.stat libelle="Moyenne" :valeur="$stats['total'] ? $echelle($stats['moyenne_generale']) . ' / ' . $max : '—'" />
    <x-ui.stat libelle="Réussite" :valeur="$stats['total'] ? round($stats['reussites'] * 100 / $stats['total']) . ' %' : '—'" :aide="'notes ≥ ' . $nombre($ecole->seuil_passage) . ' / ' . $max" />
    <x-ui.stat libelle="Plus basse · plus haute" :valeur="$stats['total'] ? $echelle($stats['note_min']) . ' · ' . $echelle($stats['note_max']) : '—'" :aide="'sur ' . $max" />
</div>

<x-ui.tableau :liste="$notes" :actifs="$actifs">
    <x-slot:outils>
        <x-ui.recherche texte="Nom ou matricule de l'élève…" />
        @foreach(['evaluation_id', 'eleve_id'] as $cache)@if(request($cache))<input type="hidden" name="{{ $cache }}" value="{{ request($cache) }}">@endif @endforeach
        <x-ui.filtres :actifs="count(array_filter(array_diff_key($actifs, ['search' => 1, 'evaluation_id' => 1, 'eleve_id' => 1])))">
            <x-ui.champ label="Année scolaire" nom="annee_scolaire_id">
                <select id="annee_scolaire_id" name="annee_scolaire_id" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>
                    @foreach($anneeScolaires as $a)<option value="{{ $a->id }}" @selected(request('annee_scolaire_id') == $a->id)>{{ $a->nom }}{{ $a->active ? ' (active)' : '' }}</option>@endforeach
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
            </div>
            <x-ui.champ label="Type d'évaluation" nom="type_evaluation">
                <select id="type_evaluation" name="type_evaluation" class="{{ Ui::CHAMP }}"><option value="">Tous</option>
                    @foreach($typesEvaluation as $code => $libelle)<option value="{{ $code }}" @selected(request('type_evaluation') === $code)>{{ $libelle }}</option>@endforeach
                </select>
            </x-ui.champ>
            <div class="grid grid-cols-2 gap-3">
                <x-ui.champ label="Note min. (sur 20)" nom="note_min"><input id="note_min" type="number" min="0" max="20" step="0.25" name="note_min" value="{{ request('note_min') }}" class="{{ Ui::CHAMP }}"></x-ui.champ>
                <x-ui.champ label="Note max. (sur 20)" nom="note_max"><input id="note_max" type="number" min="0" max="20" step="0.25" name="note_max" value="{{ request('note_max') }}" class="{{ Ui::CHAMP }}"></x-ui.champ>
                <x-ui.champ label="Du" nom="date_debut"><input id="date_debut" type="date" name="date_debut" value="{{ request('date_debut') }}" class="{{ Ui::CHAMP }}"></x-ui.champ>
                <x-ui.champ label="Au" nom="date_fin"><input id="date_fin" type="date" name="date_fin" value="{{ request('date_fin') }}" class="{{ Ui::CHAMP }}"></x-ui.champ>
            </div>
        </x-ui.filtres>
    </x-slot:outils>

    <x-slot:tete>
        <th class="{{ Ui::TH }}">Élève</th>
        <th class="{{ Ui::TH }}">Évaluation</th>
        <th class="{{ Ui::TH }} hidden md:table-cell">Classe</th>
        <th class="{{ Ui::TH }} text-right">Note</th>
        <th class="{{ Ui::TH }} hidden lg:table-cell">Date</th>
        <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
    </x-slot:tete>

    @foreach($notes as $note)
        @php $ev = $note->evaluation; @endphp
        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
            <td class="{{ Ui::TD }}">
                @if($note->eleve)
                    <a href="{{ route('admin.notes.by-eleve', $note->eleve) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $note->eleve->nom }} {{ $note->eleve->prenom }}</a>
                    <p class="text-xs text-gray-500">{{ $note->eleve->matricule }}</p>
                @else — @endif
            </td>
            <td class="{{ Ui::TD }}">
                @if($ev)
                    <a href="{{ route('admin.evaluations.show', $ev) }}" class="hover:text-primary-700 dark:hover:text-primary-300">{{ $ev->matiere?->nom }}</a>
                    <p class="max-w-xs truncate text-xs text-gray-500" title="{{ $ev->nom }}">{{ $ev->nom }}</p>
                @else — @endif
            </td>
            <td class="{{ Ui::TD }} hidden md:table-cell">{{ $ev?->classe?->nom ?? '—' }}</td>
            <td class="{{ Ui::TD }} whitespace-nowrap text-right tabular-nums">
                <span class="font-medium {{ $note->est_reussite ? 'text-gray-900 dark:text-white' : 'text-red-600 dark:text-red-400' }}">{{ $nombre($note->note) }}</span>
                <span class="text-gray-400">/ {{ $nombre($ev?->bareme ?: 20) }}</span>
            </td>
            <td class="{{ Ui::TD }} hidden whitespace-nowrap lg:table-cell">{{ $ev?->date_evaluation?->format('d/m/Y') }}</td>
            <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                <x-ui.action :href="route('admin.notes.edit', $note)" icone="modifier" titre="Modifier" />
                <form method="POST" action="{{ route('admin.notes.destroy', $note) }}" class="inline" onsubmit="return confirm('Supprimer cette note ?')">
                    @csrf @method('DELETE') <x-ui.action type="submit" icone="supprimer" titre="Supprimer" danger />
                </form>
            </td>
        </tr>
    @endforeach

    <x-slot:vide>
        <x-ui.vide :titre="array_filter($actifs) ? 'Aucune note ne correspond' : 'Aucune note'" :texte="array_filter($actifs) ? 'Retirez un filtre.' : 'Les enseignants saisissent les notes de leurs évaluations ; vous pouvez aussi les importer.'" />
    </x-slot:vide>
</x-ui.tableau>
@endsection
