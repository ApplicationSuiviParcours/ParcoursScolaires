@extends('layouts.app')

@php
    use App\Support\Ui;
    use App\Support\Statistiques;
    $bareme = rtrim(rtrim(number_format($evaluation->bareme ?: 20, 2, ',', ''), '0'), ',');
    $seuil = \App\Models\Etablissement::courant()->seuil_sur20;
    $chiffre = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',');
@endphp

@section('title', $evaluation->nom)
@section('sous-titre', collect([$evaluation->matiere?->nom, $evaluation->classe?->nom, $evaluation->date_evaluation->translatedFormat('l j F Y'), $evaluation->periode, 'coefficient ' . $chiffre($evaluation->coefficient)])->filter()->implode(' · '))
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('enseignant.evaluations.edit', $evaluation)">Modifier</x-ui.bouton>
    @if($evaluation->notes->isNotEmpty())
        <x-ui.bouton genre="secondaire" :href="route('enseignant.notes.export', $evaluation)">Exporter (Excel)</x-ui.bouton>
    @endif
    <x-ui.bouton :href="route('enseignant.notes.quick', $evaluation)">Saisir les notes</x-ui.bouton>
@endsection

@section('content')
<div class="mb-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
    <x-ui.stat accent libelle="Notes saisies" :valeur="$stats['notes_saisies'] . ' / ' . $stats['inscrits']"
               :aide="$sansNote->isEmpty() ? 'Toute la classe est notée' : $sansNote->count() . ' élève' . ($sansNote->count() > 1 ? 's' : '') . ' sans note'" />
    <x-ui.stat libelle="Moyenne" :valeur="$stats['moyenne'] === null ? '–' : Statistiques::note($stats['moyenne'])"
               :ton="$stats['moyenne'] === null ? null : ($stats['moyenne'] >= $seuil ? 'bon' : 'attention')" aide="Ramenée sur 20" />
    <x-ui.stat libelle="Réussite" :valeur="$stats['notes_saisies'] ? round($stats['taux_reussite']) . ' %' : '–'" :aide="'Notes d\'au moins ' . Statistiques::note($seuil)" />
    <x-ui.stat libelle="Plus basse · plus haute" :valeur="$stats['notes_saisies'] ? $chiffre($stats['note_min']) . ' · ' . $chiffre($stats['note_max']) : '–'" aide="Sur 20" />
</div>

<div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
    <x-ui.carte titre="Notes des élèves" :sous-titre="'Notées sur ' . $bareme" class="lg:col-span-2" serre>
        @if($notes->isEmpty())
            <x-ui.vide titre="Aucune note saisie" texte="Saisissez les notes de toute la classe sur une seule page.">
                <x-ui.bouton :href="route('enseignant.notes.quick', $evaluation)">Saisir les notes</x-ui.bouton>
            </x-ui.vide>
        @else
            <div class="overflow-x-auto">
                <table class="{{ Ui::TABLEAU }}">
                    <thead class="{{ Ui::TETE }}"><tr>
                        <th class="{{ Ui::TH }}">Élève</th>
                        <th class="{{ Ui::TH }}">Note</th>
                        <th class="{{ Ui::TH }} hidden sm:table-cell">Appréciation</th>
                        <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
                    </tr></thead>
                    <tbody class="{{ Ui::LIGNES }}">
                        @foreach($notes as $note)
                            <tr>
                                <td class="{{ Ui::TD }}">
                                    <p class="font-medium text-gray-900 dark:text-white">{{ $note->eleve?->nom }} {{ $note->eleve?->prenom }}</p>
                                    <p class="text-xs text-gray-500">{{ $note->eleve?->matricule }}</p>
                                </td>
                                <td class="{{ Ui::TD }} whitespace-nowrap">
                                    <x-ui.badge :couleur="$note->note_sur_20 >= 14 ? 'vert' : ($note->note_sur_20 >= $seuil ? 'primaire' : 'rouge')">{{ $chiffre($note->note) }} / {{ $bareme }}</x-ui.badge>
                                </td>
                                <td class="{{ Ui::TD }} hidden max-w-xs truncate text-gray-500 sm:table-cell" title="{{ $note->observation }}">{{ $note->observation ?: '—' }}</td>
                                <td class="{{ Ui::TD }} text-right"><x-ui.action :href="route('enseignant.notes.edit', $note->id)" icone="modifier" titre="Modifier la note" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.carte>

    <div class="space-y-4">
        <x-ui.carte titre="Répartition" sous-titre="Notes ramenées sur 20">
            @if($repartition['total'] === 0)
                <x-ui.vide titre="Pas encore de notes" />
            @else
                <x-ui.barres :donnees="$repartition['donnees']" :couleurs="$repartition['couleurs']" hauteur="h-36" />
            @endif
        </x-ui.carte>

        @if($sansNote->isNotEmpty() && $notes->isNotEmpty())
            <x-ui.carte titre="Sans note" :sous-titre="$sansNote->count() . ' élève' . ($sansNote->count() > 1 ? 's' : '') . ' de la classe'">
                <ul class="space-y-1.5 text-sm text-gray-700 dark:text-gray-300">
                    @foreach($sansNote->take(8) as $eleve)<li>{{ $eleve->nom }} {{ $eleve->prenom }}</li>@endforeach
                    @if($sansNote->count() > 8)<li class="text-gray-500">et {{ $sansNote->count() - 8 }} autres</li>@endif
                </ul>
                <x-ui.bouton genre="secondaire" taille="petit" class="mt-4" :href="route('enseignant.notes.quick', $evaluation)">Compléter la saisie</x-ui.bouton>
            </x-ui.carte>
        @endif

        @if($evaluation->description)
            <x-ui.carte titre="Consignes"><p class="whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ $evaluation->description }}</p></x-ui.carte>
        @endif
    </div>
</div>
@endsection
