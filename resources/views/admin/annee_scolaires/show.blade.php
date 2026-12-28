@extends('layouts.app')

@php
    use App\Support\Ui;
    $annee = $anneeScolaire;
    $total = max(1, $annee->date_debut->diffInDays($annee->date_fin));
    $avancement = (int) round(100 * min(max(0, $annee->date_debut->diffInDays(today(), false)), $total) / $total);
@endphp

@section('title', 'Année ' . $annee->nom)
@section('sous-titre', 'Du ' . $annee->date_debut->translatedFormat('d F Y') . ' au ' . $annee->date_fin->translatedFormat('d F Y'))
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.annee_scolaires.index')">Toutes les années</x-ui.bouton>
    @unless($annee->active)
        <form method="POST" action="{{ route('admin.annee_scolaires.activate', $annee) }}" onsubmit="return confirm('Faire de {{ $annee->nom }} l\'année en cours ?')">
            @csrf <x-ui.bouton genre="secondaire" type="submit">Activer</x-ui.bouton>
        </form>
    @endunless
    <x-ui.bouton :href="route('admin.annee_scolaires.edit', $annee)">Modifier</x-ui.bouton>
@endsection

@section('content')
<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-ui.stat libelle="Classes" :valeur="$stats['total_classes']" />
    <x-ui.stat libelle="Inscriptions" :valeur="$stats['total_inscriptions']" />
    <x-ui.stat libelle="Évaluations" :valeur="$stats['total_evaluations']" />
    <x-ui.stat libelle="Créneaux d'emploi du temps" :valeur="$stats['total_emplois']" />
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <x-ui.carte titre="L'année">
        <dl class="space-y-4">
            <x-ui.info libelle="État">
                @if($annee->active)<x-ui.badge couleur="vert">Active</x-ui.badge>@elseif($annee->date_fin->isPast())<x-ui.badge couleur="gris">Terminée</x-ui.badge>@else<x-ui.badge couleur="orange">Non active</x-ui.badge>@endif
            </x-ui.info>
            <x-ui.info libelle="Avancement">
                <div class="mt-1 flex items-center gap-3">
                    <div class="h-2 flex-1 rounded-full bg-gray-100 dark:bg-white/10" aria-hidden="true"><div class="h-2 rounded-full bg-primary-500" style="width: {{ $avancement }}%"></div></div>
                    <span class="text-xs tabular-nums text-gray-600 dark:text-gray-400">{{ $avancement }} %</span>
                </div>
            </x-ui.info>
            <x-ui.info libelle="Durée" :valeur="$total . ' jours'" />
            <x-ui.info libelle="Créée le" :valeur="$annee->created_at?->format('d/m/Y')" />
        </dl>
    </x-ui.carte>

    <div class="lg:col-span-2">
        <x-ui.onglets cle="annee-scolaire" :onglets="['inscriptions' => 'Dernières inscriptions', 'evaluations' => 'Dernières évaluations', 'emplois' => 'Emploi du temps']">
            <x-ui.panneau nom="inscriptions" premier>
                <x-ui.tableau>
                    <x-slot:tete><th class="{{ Ui::TH }}">Élève</th><th class="{{ Ui::TH }}">Classe</th><th class="{{ Ui::TH }}">Date</th><th class="{{ Ui::TH }}">Statut</th></x-slot:tete>
                    @forelse($annee->inscriptions as $inscription)
                        <tr>
                            <td class="{{ Ui::TD }} font-medium text-gray-900 dark:text-white">{{ $inscription->eleve?->nom }} {{ $inscription->eleve?->prenom }}</td>
                            <td class="{{ Ui::TD }}">{{ $inscription->classe?->nom ?? '—' }}</td>
                            <td class="{{ Ui::TD }} whitespace-nowrap">{{ $inscription->date_inscription?->format('d/m/Y') }}</td>
                            <td class="{{ Ui::TD }}">@if($inscription->statut)<x-ui.badge couleur="vert">Active</x-ui.badge>@else<x-ui.badge couleur="gris">Close</x-ui.badge>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-ui.vide titre="Aucune inscription pour cette année" /></td></tr>
                    @endforelse
                </x-ui.tableau>
            </x-ui.panneau>
            <x-ui.panneau nom="evaluations">
                <x-ui.tableau>
                    <x-slot:tete><th class="{{ Ui::TH }}">Évaluation</th><th class="{{ Ui::TH }}">Classe · matière</th><th class="{{ Ui::TH }}">Date</th></x-slot:tete>
                    @forelse($annee->evaluations as $evaluation)
                        <tr>
                            <td class="{{ Ui::TD }}"><p class="font-medium text-gray-900 dark:text-white">{{ $evaluation->nom }}</p><p class="text-xs text-gray-500">{{ $evaluation->type_libelle }}</p></td>
                            <td class="{{ Ui::TD }}">{{ $evaluation->classe?->nom }} · {{ $evaluation->matiere?->nom }}</td>
                            <td class="{{ Ui::TD }} whitespace-nowrap">{{ $evaluation->date_evaluation?->format('d/m/Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><x-ui.vide titre="Aucune évaluation pour cette année" /></td></tr>
                    @endforelse
                </x-ui.tableau>
            </x-ui.panneau>
            <x-ui.panneau nom="emplois">
                <x-ui.tableau>
                    <x-slot:tete><th class="{{ Ui::TH }}">Matière</th><th class="{{ Ui::TH }}">Classe</th><th class="{{ Ui::TH }}">Enseignant</th><th class="{{ Ui::TH }}">Créneau</th></x-slot:tete>
                    @forelse($annee->emploiDuTemps as $emploi)
                        <tr>
                            <td class="{{ Ui::TD }} font-medium text-gray-900 dark:text-white">{{ $emploi->matiere?->nom ?? '—' }}</td>
                            <td class="{{ Ui::TD }}">{{ $emploi->classe?->nom ?? '—' }}</td>
                            <td class="{{ Ui::TD }}">{{ $emploi->enseignant ? $emploi->enseignant->prenom . ' ' . $emploi->enseignant->nom : '—' }}</td>
                            <td class="{{ Ui::TD }} whitespace-nowrap">{{ \App\Models\EmploiDuTemps::JOURS[(int) $emploi->jour] ?? '' }} {{ mb_substr($emploi->heure_debut ?? '', 0, 5) }}–{{ mb_substr($emploi->heure_fin ?? '', 0, 5) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-ui.vide titre="Aucun créneau pour cette année" /></td></tr>
                    @endforelse
                </x-ui.tableau>
            </x-ui.panneau>
        </x-ui.onglets>
    </div>
</div>
@endsection
