@extends('layouts.app')

@section('title', 'Mes évaluations')
@section('sous-titre', 'Programmer vos évaluations, puis saisir les notes.')
@section('actions')
    <x-ui.bouton icone="plus" :href="route('enseignant.evaluations.create')">Nouvelle évaluation</x-ui.bouton>
@endsection

@php
    use App\Support\Ui;
    $couleursType = ['devoir' => 'primaire', 'examen' => 'orange', 'controle' => 'gris', 'interrogation' => 'vert'];
    $filtre = collect($filtres)->filter()->isNotEmpty();
@endphp

@section('content')
<div class="mb-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
    <x-ui.stat accent libelle="Évaluations" :valeur="$stats['total']" aide="Toutes vos évaluations" />
    <x-ui.stat libelle="À venir" :valeur="$stats['a_venir']" aide="Aujourd'hui et après" />
    <x-ui.stat libelle="Notes à saisir" :valeur="$stats['sans_notes']" :lien="$stats['sans_notes'] ? route('enseignant.notes.index') : null"
               :ton="$stats['sans_notes'] ? 'attention' : 'bon'" :aide="$stats['sans_notes'] ? 'Évaluations passées sans notes' : 'Tout est saisi'" />
    <x-ui.stat libelle="Moyenne" :valeur="$stats['moyenne'] === null ? '–' : \App\Support\Statistiques::note($stats['moyenne'])" aide="De toutes vos notes, sur 20" />
</div>

<x-ui.carte serre>
    <form method="GET" class="flex flex-col gap-3 border-b border-gray-100 p-5 dark:border-white/10 lg:flex-row lg:items-center">
        <label for="q" class="sr-only">Rechercher</label>
        <input id="q" name="q" value="{{ $filtres['q'] ?? '' }}" placeholder="Nom ou matière…" class="{{ Ui::CHAMP }} lg:max-w-xs">
        <select name="classe_id" aria-label="Classe" class="{{ Ui::CHAMP }} lg:w-44" onchange="this.form.submit()">
            <option value="">Toutes les classes</option>
            @foreach($classes as $classe)<option value="{{ $classe->id }}" @selected(($filtres['classe_id'] ?? '') == $classe->id)>{{ $classe->nom }}</option>@endforeach
        </select>
        <select name="periode" aria-label="Période" class="{{ Ui::CHAMP }} lg:w-44" onchange="this.form.submit()">
            <option value="">Toutes les périodes</option>
            @foreach(\App\Models\Etablissement::courant()->periodes() as $p)<option value="{{ $p }}" @selected(($filtres['periode'] ?? '') === $p)>{{ $p }}</option>@endforeach
        </select>
        <select name="quand" aria-label="Date" class="{{ Ui::CHAMP }} lg:w-40" onchange="this.form.submit()">
            <option value="">Toutes les dates</option>
            <option value="a_venir" @selected(($filtres['quand'] ?? '') === 'a_venir')>À venir</option>
            <option value="passees" @selected(($filtres['quand'] ?? '') === 'passees')>Passées</option>
        </select>
        <div class="flex gap-2">
            <x-ui.bouton genre="secondaire" type="submit">Rechercher</x-ui.bouton>
            @if($filtre)<x-ui.bouton genre="discret" :href="route('enseignant.evaluations.index')">Effacer</x-ui.bouton>@endif
        </div>
    </form>

    @if($evaluations->isEmpty())
        <x-ui.vide :titre="$filtre ? 'Aucune évaluation ne correspond' : 'Aucune évaluation pour le moment'"
                   :texte="$filtre ? 'Modifiez ou effacez les filtres.' : 'Programmez votre première évaluation pour pouvoir saisir les notes.'">
            @unless($filtre)<x-ui.bouton icone="plus" :href="route('enseignant.evaluations.create')">Nouvelle évaluation</x-ui.bouton>@endunless
        </x-ui.vide>
    @else
        <div class="overflow-x-auto">
            <table class="{{ Ui::TABLEAU }}">
                <thead class="{{ Ui::TETE }}"><tr>
                    <th class="{{ Ui::TH }}">Date</th>
                    <th class="{{ Ui::TH }}">Évaluation</th>
                    <th class="{{ Ui::TH }} hidden md:table-cell">Classe</th>
                    <th class="{{ Ui::TH }} hidden lg:table-cell">Coefficient</th>
                    <th class="{{ Ui::TH }}">Notes</th>
                    <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
                </tr></thead>
                <tbody class="{{ Ui::LIGNES }}">
                    @foreach($evaluations as $evaluation)
                        @php $passee = $evaluation->date_evaluation->lt(today()); @endphp
                        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.03]">
                            <td class="{{ Ui::TD }} whitespace-nowrap tabular-nums">
                                {{ $evaluation->date_evaluation->format('d/m/Y') }}
                                @if($evaluation->date_evaluation->isToday())<x-ui.badge couleur="orange" class="ml-1">Aujourd'hui</x-ui.badge>@endif
                            </td>
                            <td class="{{ Ui::TD }}">
                                <a href="{{ route('enseignant.evaluations.show', $evaluation) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $evaluation->nom }}</a>
                                <p class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-gray-500">
                                    {{ $evaluation->matiere?->nom }} · {{ $evaluation->periode }}
                                    <x-ui.badge :couleur="$couleursType[$evaluation->type] ?? 'gris'">{{ $evaluation->type_libelle }}</x-ui.badge>
                                    <span class="md:hidden">· {{ $evaluation->classe?->nom }}</span>
                                </p>
                            </td>
                            <td class="{{ Ui::TD }} hidden whitespace-nowrap md:table-cell">{{ $evaluation->classe?->nom }}</td>
                            <td class="{{ Ui::TD }} hidden whitespace-nowrap tabular-nums lg:table-cell">coef. {{ rtrim(rtrim(number_format($evaluation->coefficient, 2, ',', ''), '0'), ',') }} · sur {{ rtrim(rtrim(number_format($evaluation->bareme, 2, ',', ''), '0'), ',') }}</td>
                            <td class="{{ Ui::TD }} whitespace-nowrap">
                                @if($evaluation->notes_count)
                                    <x-ui.badge couleur="vert">{{ $evaluation->notes_count }} note{{ $evaluation->notes_count > 1 ? 's' : '' }}</x-ui.badge>
                                @elseif($passee)
                                    <x-ui.badge couleur="orange">À saisir</x-ui.badge>
                                @else
                                    <x-ui.badge>À venir</x-ui.badge>
                                @endif
                            </td>
                            <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                                <x-ui.action :href="route('enseignant.notes.quick', $evaluation)" icone="notes" titre="Saisir les notes" />
                                <x-ui.action :href="route('enseignant.evaluations.edit', $evaluation)" icone="modifier" titre="Modifier" />
                                @unless($evaluation->notes_count)
                                    <form method="POST" action="{{ route('enseignant.evaluations.destroy', $evaluation) }}" class="inline"
                                          onsubmit="return confirm('Supprimer l\'évaluation « {{ e(addslashes($evaluation->nom)) }} » ?')">
                                        @csrf @method('DELETE')
                                        <x-ui.action type="submit" icone="supprimer" titre="Supprimer" danger />
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-pagination :liste="$evaluations" />
    @endif
</x-ui.carte>
@endsection
