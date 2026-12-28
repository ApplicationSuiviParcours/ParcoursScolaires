@extends('layouts.app')

@php
    use App\Support\Ui;
    $ecole = \App\Models\Etablissement::courant();
    $max = (float) ($ecole->note_max ?: 20);
    $nombre = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',');
    $echelle = fn ($sur20) => $nombre($sur20 * $max / 20);
    $notes = $notes->sortBy(fn ($n) => [$n->evaluation?->matiere?->nom, $n->evaluation?->date_evaluation])->values();
@endphp

@section('title', 'Relevé de notes')
@section('sous-titre', $eleve->prenom . ' ' . $eleve->nom . ' · ' . $periode . ($anneeScolaire ? ' · ' . $anneeScolaire->nom : ''))
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.eleves.show', $eleve)">Fiche de l'élève</x-ui.bouton>
    <x-ui.bouton icone="export" :href="route('admin.eleves.releve-notes-pdf', ['eleve' => $eleve->id, 'periode' => $periode, 'annee_scolaire_id' => $anneeScolaire?->id])">PDF</x-ui.bouton>
@endsection

@section('content')
<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-3">
    <x-ui.stat libelle="Moyenne de la période" :valeur="$moyenne !== null ? $echelle($moyenne) . ' / ' . $nombre($max) : '—'"
               :aide="$moyenne !== null ? ($moyenne >= $ecole->seuil_sur20 ? 'au-dessus du seuil' : 'sous le seuil de ' . $echelle($ecole->seuil_sur20)) : null"
               :ton="$moyenne !== null ? ($moyenne >= $ecole->seuil_sur20 ? 'bon' : 'alerte') : null" />
    <x-ui.stat libelle="Notes" :valeur="$notes->count()" />
    <x-ui.stat libelle="Matières" :valeur="$notes->pluck('evaluation.matiere_id')->unique()->count()" class="col-span-2 lg:col-span-1" />
</div>

<x-ui.tableau>
    <x-slot:outils>
        <div class="flex flex-wrap gap-3">
            <div class="w-44">
                <label for="periode" class="sr-only">Période</label>
                <select id="periode" name="periode" onchange="this.form.submit()" class="{{ Ui::CHAMP }}">
                    @foreach($ecole->periodes() as $p)<option value="{{ $p }}" @selected($periode === $p)>{{ $p }}</option>@endforeach
                </select>
            </div>
            <div class="w-44">
                <label for="annee_scolaire_id" class="sr-only">Année scolaire</label>
                <select id="annee_scolaire_id" name="annee_scolaire_id" onchange="this.form.submit()" class="{{ Ui::CHAMP }}">
                    @foreach(\App\Models\AnneeScolaire::orderByDesc('date_debut')->get() as $a)<option value="{{ $a->id }}" @selected($anneeScolaire?->id === $a->id)>{{ $a->nom }}</option>@endforeach
                </select>
            </div>
        </div>
    </x-slot:outils>
    <x-slot:tete>
        <th class="{{ Ui::TH }}">Matière</th>
        <th class="{{ Ui::TH }}">Évaluation</th>
        <th class="{{ Ui::TH }} hidden sm:table-cell">Date</th>
        <th class="{{ Ui::TH }} hidden md:table-cell text-right">Coef.</th>
        <th class="{{ Ui::TH }} text-right">Note</th>
        <th class="{{ Ui::TH }} hidden lg:table-cell">Appréciation</th>
    </x-slot:tete>
    @foreach($notes as $note)
        @php $ev = $note->evaluation; @endphp
        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
            <td class="{{ Ui::TD }} font-medium text-gray-900 dark:text-white">{{ $ev?->matiere?->nom ?? '—' }}</td>
            <td class="{{ Ui::TD }}">{{ $ev?->nom }}<span class="block text-xs text-gray-500">{{ $ev?->type_libelle }}</span></td>
            <td class="{{ Ui::TD }} hidden whitespace-nowrap sm:table-cell">{{ $ev?->date_evaluation ? \Illuminate\Support\Carbon::parse($ev->date_evaluation)->format('d/m/Y') : '—' }}</td>
            <td class="{{ Ui::TD }} hidden text-right tabular-nums md:table-cell">{{ $nombre($ev?->coefficient ?? 1) }}</td>
            <td class="{{ Ui::TD }} whitespace-nowrap text-right font-medium tabular-nums {{ $note->note_sur_20 !== null && $note->note_sur_20 < $ecole->seuil_sur20 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-white' }}">
                {{ $note->note_sur_20 !== null ? $echelle($note->note_sur_20) . ' / ' . $nombre($max) : 'absent' }}
            </td>
            <td class="{{ Ui::TD }} hidden lg:table-cell">{{ $note->appreciation ?: '—' }}</td>
        </tr>
    @endforeach
    <x-slot:vide><x-ui.vide titre="Aucune note pour cette période" texte="Choisissez une autre période ou une autre année." /></x-slot:vide>
</x-ui.tableau>
@endsection
