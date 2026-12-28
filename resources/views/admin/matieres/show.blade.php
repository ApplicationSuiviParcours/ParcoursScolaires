@extends('layouts.app')

@php
    use App\Support\Ui;
    use App\Support\Statistiques;
    $seuil = \App\Models\Etablissement::courant()->seuil_sur20;
    $aDesNotes = $stats['moyenne_notes'] > 0;
@endphp

@section('title', $matiere->nom)
@section('sous-titre', 'Code ' . $matiere->code . ' · coefficient ' . $matiere->coefficient)
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.matieres.index')">Toutes les matières</x-ui.bouton>
    <x-ui.bouton :href="route('admin.matieres.edit', $matiere)">Modifier</x-ui.bouton>
@endsection

@section('content')
<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-ui.stat libelle="Classes" :valeur="$stats['total_classes']" />
    <x-ui.stat libelle="Enseignants" :valeur="$stats['total_enseignants']" />
    <x-ui.stat libelle="Évaluations" :valeur="$stats['total_evaluations']" />
    <x-ui.stat libelle="Moyenne des notes" :valeur="$aDesNotes ? Statistiques::note($stats['moyenne_notes']) : '—'" :aide="$aDesNotes ? 'de ' . Statistiques::note($stats['note_min']) . ' à ' . Statistiques::note($stats['note_max']) : 'aucune note'" :ton="$aDesNotes && $stats['moyenne_notes'] < $seuil ? 'alerte' : null" />
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="space-y-6">
        <x-ui.carte titre="La matière">
            <dl class="space-y-4">
                <x-ui.info libelle="Code"><x-ui.badge>{{ $matiere->code }}</x-ui.badge></x-ui.info>
                <x-ui.info libelle="Coefficient par défaut" :valeur="$matiere->coefficient" />
                <x-ui.info libelle="Créneaux par semaine" :valeur="$stats['total_heures_cours']" />
                <x-ui.info libelle="Absences notées" :valeur="$stats['total_absences']" />
                <x-ui.info libelle="Description" :valeur="$matiere->description" />
            </dl>
        </x-ui.carte>
    </div>

    <div class="lg:col-span-2">
        <x-ui.onglets cle="matiere" :onglets="['classes' => 'Classes', 'enseignants' => 'Enseignants', 'evaluations' => 'Dernières évaluations', 'absences' => 'Dernières absences']">
            <x-ui.panneau nom="classes" premier>
                <x-ui.tableau>
                    <x-slot:tete><th class="{{ Ui::TH }}">Classe</th><th class="{{ Ui::TH }}">Année</th><th class="{{ Ui::TH }} text-right">Coefficient</th></x-slot:tete>
                    @forelse($matiere->classeMatieres as $cm)
                        <tr>
                            <td class="{{ Ui::TD }} font-medium text-gray-900 dark:text-white">{{ $cm->classe?->nom ?? '—' }}</td>
                            <td class="{{ Ui::TD }}">{{ $cm->classe?->anneeScolaire?->nom ?? '—' }}</td>
                            <td class="{{ Ui::TD }} text-right tabular-nums">{{ $cm->coefficient ?? $matiere->coefficient }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><x-ui.vide titre="Enseignée dans aucune classe" texte="Rattachez-la aux classes dans « Matières par classe »." /></td></tr>
                    @endforelse
                </x-ui.tableau>
            </x-ui.panneau>
            <x-ui.panneau nom="enseignants">
                <x-ui.tableau>
                    <x-slot:tete><th class="{{ Ui::TH }}">Enseignant</th><th class="{{ Ui::TH }}">Classe</th></x-slot:tete>
                    @forelse($matiere->enseignantMatiereClasses as $affectation)
                        <tr>
                            <td class="{{ Ui::TD }} font-medium text-gray-900 dark:text-white">{{ $affectation->enseignant ? $affectation->enseignant->prenom . ' ' . $affectation->enseignant->nom : '—' }}</td>
                            <td class="{{ Ui::TD }}">{{ $affectation->classe?->nom ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2"><x-ui.vide titre="Aucun enseignant affecté" /></td></tr>
                    @endforelse
                </x-ui.tableau>
            </x-ui.panneau>
            <x-ui.panneau nom="evaluations">
                <x-ui.tableau>
                    <x-slot:tete><th class="{{ Ui::TH }}">Évaluation</th><th class="{{ Ui::TH }}">Classe</th><th class="{{ Ui::TH }}">Date</th><th class="{{ Ui::TH }} text-right">Notes</th></x-slot:tete>
                    @forelse($matiere->evaluations as $evaluation)
                        <tr>
                            <td class="{{ Ui::TD }} font-medium text-gray-900 dark:text-white">{{ $evaluation->nom }}</td>
                            <td class="{{ Ui::TD }}">{{ $evaluation->classe?->nom ?? '—' }}</td>
                            <td class="{{ Ui::TD }} whitespace-nowrap">{{ $evaluation->date_evaluation?->format('d/m/Y') }}</td>
                            <td class="{{ Ui::TD }} text-right tabular-nums">{{ $evaluation->notes->count() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-ui.vide titre="Aucune évaluation" /></td></tr>
                    @endforelse
                </x-ui.tableau>
            </x-ui.panneau>
            <x-ui.panneau nom="absences">
                <x-ui.tableau>
                    <x-slot:tete><th class="{{ Ui::TH }}">Élève</th><th class="{{ Ui::TH }}">Date</th><th class="{{ Ui::TH }}">Statut</th></x-slot:tete>
                    @forelse($matiere->absences as $absence)
                        <tr>
                            <td class="{{ Ui::TD }} font-medium text-gray-900 dark:text-white">{{ $absence->eleve?->nom }} {{ $absence->eleve?->prenom }}</td>
                            <td class="{{ Ui::TD }} whitespace-nowrap">{{ $absence->date_absence?->format('d/m/Y') }}</td>
                            <td class="{{ Ui::TD }}">@if($absence->justifiee)<x-ui.badge couleur="vert">Justifiée</x-ui.badge>@else<x-ui.badge couleur="orange">Non justifiée</x-ui.badge>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><x-ui.vide titre="Aucune absence" /></td></tr>
                    @endforelse
                </x-ui.tableau>
            </x-ui.panneau>
        </x-ui.onglets>
    </div>
</div>
@endsection
