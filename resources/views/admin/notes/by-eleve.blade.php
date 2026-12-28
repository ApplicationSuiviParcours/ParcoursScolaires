@extends('layouts.app')

@php
    use App\Support\Ui;
    $ecole = \App\Models\Etablissement::courant();
    $max = $ecole->note_max ?: 20;
    $nombre = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',');
    $echelle = fn ($sur20) => $nombre($sur20 * $max / 20);
    $calcul = app(\App\Services\CalculBulletinService::class);
    $filtre = $anneeScolaireId || $periode || $matiereId;
@endphp

@section('title', 'Notes de ' . $eleve->prenom . ' ' . $eleve->nom)
@section('sous-titre', 'Matricule ' . $eleve->matricule)
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.eleves.show', $eleve)">Fiche de l'élève</x-ui.bouton>
    <x-ui.bouton genre="secondaire" :href="route('admin.notes.index', ['eleve_id' => $eleve->id])">En liste</x-ui.bouton>
@endsection

@section('content')
<form method="GET" class="{{ Ui::CARTE }} mb-6 grid grid-cols-1 gap-4 p-4 sm:grid-cols-3 lg:items-end">
    <x-ui.champ label="Année scolaire" nom="annee_scolaire_id">
        <select id="annee_scolaire_id" name="annee_scolaire_id" class="{{ Ui::CHAMP }}" onchange="this.form.submit()"><option value="">Toutes</option>
            @foreach($anneeScolaires as $a)<option value="{{ $a->id }}" @selected($anneeScolaireId == $a->id)>{{ $a->nom }}{{ $a->active ? ' (active)' : '' }}</option>@endforeach
        </select>
    </x-ui.champ>
    <x-ui.champ label="Période" nom="periode">
        <select id="periode" name="periode" class="{{ Ui::CHAMP }}" onchange="this.form.submit()"><option value="">Toutes</option>
            @foreach($periodes as $p)<option @selected($periode === $p)>{{ $p }}</option>@endforeach
        </select>
    </x-ui.champ>
    <x-ui.champ label="Matière" nom="matiere_id">
        <select id="matiere_id" name="matiere_id" class="{{ Ui::CHAMP }}" onchange="this.form.submit()"><option value="">Toutes</option>
            @foreach($matieres as $m)<option value="{{ $m->id }}" @selected($matiereId == $m->id)>{{ $m->nom }}</option>@endforeach
        </select>
    </x-ui.champ>
    <noscript><x-ui.bouton type="submit">Afficher</x-ui.bouton></noscript>
</form>

<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-ui.stat libelle="Notes" :valeur="$stats['total_notes']" />
    <x-ui.stat libelle="Moyenne générale" :valeur="$stats['total_notes'] ? $echelle($stats['moyenne_generale']) . ' / ' . $max : '—'" aide="pondérée par les coefficients" />
    <x-ui.stat libelle="Notes réussies" :valeur="$stats['reussites'] . ' / ' . $stats['total_notes']" :aide="'≥ ' . $nombre($ecole->seuil_passage) . ' / ' . $max" />
    <x-ui.stat libelle="Plus basse · plus haute" :valeur="$stats['total_notes'] ? $echelle($stats['note_min']) . ' · ' . $echelle($stats['note_max']) : '—'" :aide="'sur ' . $max" />
</div>

@forelse($notes as $matiere => $notesMatiere)
    @php $moyenne = $calcul->moyenneMatiere($notesMatiere); @endphp
    <x-ui.tableau class="mb-6">
        <x-slot:outils>
            <h2 class="text-base font-semibold text-gray-900 dark:text-white">{{ $matiere }}</h2>
            <span class="text-sm text-gray-500">moyenne <span class="font-semibold tabular-nums {{ $moyenne !== null && $moyenne < $ecole->seuil_sur20 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-white' }}">{{ $moyenne !== null ? $echelle($moyenne) . ' / ' . $max : '—' }}</span> · {{ $notesMatiere->count() }} note(s)</span>
        </x-slot:outils>
        <x-slot:tete>
            <th class="{{ Ui::TH }}">Évaluation</th>
            <th class="{{ Ui::TH }} hidden sm:table-cell">Date</th>
            <th class="{{ Ui::TH }} text-right">Note</th>
            <th class="{{ Ui::TH }} hidden md:table-cell">Observation</th>
            <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
        </x-slot:tete>
        @foreach($notesMatiere->sortByDesc(fn ($n) => $n->evaluation?->date_evaluation) as $note)
            <tr>
                <td class="{{ Ui::TD }}">
                    @if($note->evaluation)<a href="{{ route('admin.evaluations.show', $note->evaluation) }}" class="hover:text-primary-700 dark:hover:text-primary-300">{{ $note->evaluation->nom }}</a>
                    <p class="text-xs text-gray-500">{{ $note->evaluation->type_libelle }} · coef. {{ $nombre($note->evaluation->coefficient) }} · {{ $note->evaluation->periode }}</p>@endif
                </td>
                <td class="{{ Ui::TD }} hidden whitespace-nowrap sm:table-cell">{{ $note->evaluation?->date_evaluation?->format('d/m/Y') }}</td>
                <td class="{{ Ui::TD }} whitespace-nowrap text-right tabular-nums">
                    <span class="font-medium {{ $note->est_reussite ? 'text-gray-900 dark:text-white' : 'text-red-600 dark:text-red-400' }}">{{ $nombre($note->note) }}</span>
                    <span class="text-gray-400">/ {{ $nombre($note->evaluation?->bareme ?: 20) }}</span>
                </td>
                <td class="{{ Ui::TD }} hidden max-w-xs truncate md:table-cell" title="{{ $note->observation }}">{{ $note->observation ?: '—' }}</td>
                <td class="{{ Ui::TD }} text-right"><x-ui.action :href="route('admin.notes.edit', $note)" icone="modifier" titre="Modifier" /></td>
            </tr>
        @endforeach
    </x-ui.tableau>
@empty
    <x-ui.carte><x-ui.vide :titre="$filtre ? 'Aucune note avec ces filtres' : 'Aucune note'" :texte="$filtre ? 'Changez l\'année, la période ou la matière.' : 'Cet élève n\'a encore aucune note.'" /></x-ui.carte>
@endforelse
@endsection
