@extends('layouts.app')

@section('title', 'Saisir les notes')
@section('sous-titre', 'Les évaluations qui attendent des notes, puis toutes vos notes.')
@section('actions')
    <x-ui.bouton genre="secondaire" icone="plus" :href="route('enseignant.evaluations.create')">Nouvelle évaluation</x-ui.bouton>
@endsection

@php
    use App\Support\Ui;
    use App\Support\Statistiques;
    $seuil = \App\Models\Etablissement::courant()->seuil_sur20;
    $chiffre = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',');
    $filtre = collect($filtres)->filter()->isNotEmpty();
@endphp

@section('content')
{{-- Ce qui attend une saisie --}}
<x-ui.carte titre="À noter" :sous-titre="$aNoter->isEmpty() ? 'Toutes vos évaluations passées sont notées.' : $aNoter->count() . ' évaluation' . ($aNoter->count() > 1 ? 's' : '') . ' à compléter'" class="mb-6" serre>
    @if($aNoter->isEmpty())
        <x-ui.vide titre="Tout est à jour" texte="Les évaluations apparaîtront ici après leur date, tant que des élèves n'ont pas de note." />
    @else
        <ul class="{{ Ui::LIGNES }}">
            @foreach($aNoter->take(6) as $evaluation)
                @php $part = $evaluation->inscrits ? round(100 * $evaluation->notes_count / $evaluation->inscrits) : 0; @endphp
                <li class="flex flex-col gap-3 px-5 py-3.5 sm:flex-row sm:items-center">
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium text-gray-900 dark:text-white">{{ $evaluation->nom }}</p>
                        <p class="text-xs text-gray-500">{{ $evaluation->classe?->nom }} · {{ $evaluation->matiere?->nom }} · {{ $evaluation->date_evaluation->translatedFormat('d M Y') }}</p>
                    </div>
                    <div class="flex items-center gap-3 sm:w-48">
                        <div class="h-2 flex-1 rounded-full bg-gray-100 dark:bg-white/10" aria-hidden="true"><div class="h-2 rounded-full bg-primary-500" style="width: {{ $part }}%"></div></div>
                        <span class="whitespace-nowrap text-xs font-medium text-gray-600 dark:text-gray-400 tabular-nums">{{ $evaluation->notes_count }} / {{ $evaluation->inscrits }}</span>
                    </div>
                    <x-ui.bouton taille="petit" :href="route('enseignant.notes.quick', $evaluation)">{{ $evaluation->notes_count ? 'Compléter' : 'Saisir' }}</x-ui.bouton>
                </li>
            @endforeach
        </ul>
        @if($aNoter->count() > 6)
            <p class="border-t border-gray-100 px-5 py-3 text-sm text-gray-500 dark:border-white/10">Et {{ $aNoter->count() - 6 }} autre(s) : voir <a href="{{ route('enseignant.evaluations.index', ['quand' => 'passees']) }}" class="font-medium text-primary-700 hover:underline dark:text-primary-300">mes évaluations passées</a>.</p>
        @endif
    @endif
</x-ui.carte>

{{-- Toutes les notes --}}
<x-ui.carte titre="Toutes mes notes" :sous-titre="$statistiques['total'] ? $statistiques['total'] . ' notes · moyenne ' . Statistiques::note($statistiques['moyenne_generale']) . ' · ' . round(100 * $statistiques['reussites'] / $statistiques['total']) . ' % au-dessus de ' . Statistiques::note($seuil) : null" serre>
    <form method="GET" class="grid grid-cols-1 gap-3 border-b border-gray-100 p-5 dark:border-white/10 sm:grid-cols-2 xl:grid-cols-[1.4fr_1fr_1fr_1.4fr_auto]">
        <label class="sr-only" for="eleve">Élève</label>
        <input id="eleve" name="eleve" value="{{ $filtres['eleve'] ?? '' }}" placeholder="Nom ou matricule de l'élève…" class="{{ Ui::CHAMP }}">
        <select name="classe" aria-label="Classe" class="{{ Ui::CHAMP }}" onchange="this.form.submit()">
            <option value="">Toutes les classes</option>
            @foreach($classes as $c)<option value="{{ $c->id }}" @selected(($filtres['classe'] ?? '') == $c->id)>{{ $c->nom }}</option>@endforeach
        </select>
        <select name="matiere" aria-label="Matière" class="{{ Ui::CHAMP }}" onchange="this.form.submit()">
            <option value="">Toutes les matières</option>
            @foreach($matieres as $m)<option value="{{ $m->id }}" @selected(($filtres['matiere'] ?? '') == $m->id)>{{ $m->nom }}</option>@endforeach
        </select>
        <select name="evaluation" aria-label="Évaluation" class="{{ Ui::CHAMP }}" onchange="this.form.submit()">
            <option value="">Toutes les évaluations</option>
            @foreach($evaluations as $e)<option value="{{ $e->id }}" @selected(($filtres['evaluation'] ?? '') == $e->id)>{{ $e->date_evaluation->format('d/m') }} · {{ $e->nom }}</option>@endforeach
        </select>
        <div class="flex gap-2">
            <x-ui.bouton genre="secondaire" type="submit">Rechercher</x-ui.bouton>
            @if($filtre)<x-ui.bouton genre="discret" :href="route('enseignant.notes.index')">Effacer</x-ui.bouton>@endif
        </div>
    </form>

    @if($notes->isEmpty())
        <x-ui.vide :titre="$filtre ? 'Aucune note ne correspond' : 'Aucune note saisie'" :texte="$filtre ? 'Modifiez ou effacez les filtres.' : 'Les notes apparaîtront ici après votre première saisie.'" />
    @else
        <div class="overflow-x-auto">
            <table class="{{ Ui::TABLEAU }}">
                <thead class="{{ Ui::TETE }}"><tr>
                    <th class="{{ Ui::TH }}">Élève</th>
                    <th class="{{ Ui::TH }}">Évaluation</th>
                    <th class="{{ Ui::TH }}">Note</th>
                    <th class="{{ Ui::TH }} hidden lg:table-cell">Appréciation</th>
                    <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
                </tr></thead>
                <tbody class="{{ Ui::LIGNES }}">
                    @foreach($notes as $note)
                        <tr>
                            <td class="{{ Ui::TD }}">
                                <p class="font-medium text-gray-900 dark:text-white">{{ $note->eleve?->nom }} {{ $note->eleve?->prenom }}</p>
                                <p class="text-xs text-gray-500">{{ $note->evaluation?->classe?->nom }}</p>
                            </td>
                            <td class="{{ Ui::TD }}">
                                <a href="{{ route('enseignant.evaluations.show', $note->evaluation_id) }}" class="text-gray-900 hover:text-primary-700 dark:text-gray-100 dark:hover:text-primary-300">{{ $note->evaluation?->nom }}</a>
                                <p class="text-xs text-gray-500">{{ $note->evaluation?->matiere?->nom }} · {{ $note->evaluation?->date_evaluation?->format('d/m/Y') }}</p>
                            </td>
                            <td class="{{ Ui::TD }} whitespace-nowrap">
                                <x-ui.badge :couleur="$note->note_sur_20 >= 14 ? 'vert' : ($note->note_sur_20 >= $seuil ? 'primaire' : 'rouge')">{{ $chiffre($note->note) }} / {{ $chiffre($note->evaluation?->bareme ?: 20) }}</x-ui.badge>
                            </td>
                            <td class="{{ Ui::TD }} hidden max-w-xs truncate text-gray-500 lg:table-cell" title="{{ $note->observation }}">{{ $note->observation ?: '—' }}</td>
                            <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                                <x-ui.action :href="route('enseignant.notes.edit', $note->id)" icone="modifier" titre="Modifier" />
                                <form method="POST" action="{{ route('enseignant.notes.destroy', $note->id) }}" class="inline" onsubmit="return confirm('Supprimer cette note ?')">
                                    @csrf @method('DELETE')
                                    <x-ui.action type="submit" icone="supprimer" titre="Supprimer" danger />
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-pagination :liste="$notes" />
    @endif
</x-ui.carte>
@endsection
