@extends('layouts.app')

@section('title', 'Bilan des absences')
@section('sous-titre', 'Les douze derniers mois, pour les élèves de vos classes.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('enseignant.absences.index')">Liste des absences</x-ui.bouton>
@endsection

@php use App\Support\Ui; @endphp

@section('content')
<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-ui.stat libelle="Absences" :valeur="$statistiques['total_absences']" aide="depuis le début" />
    <x-ui.stat libelle="Ce mois-ci" :valeur="$statistiques['ce_mois']" :aide="now()->translatedFormat('F Y')" />
    <x-ui.stat libelle="Non justifiées" :valeur="$statistiques['non_justifiees']" :lien="route('enseignant.absences.index', ['statut' => 'non_justifie'])" :ton="$statistiques['non_justifiees'] ? 'attention' : 'bon'" :aide="$statistiques['non_justifiees'] ? 'à suivre' : 'aucune'" />
    <x-ui.stat libelle="Justifiées" :valeur="$statistiques['taux_justification'] . ' %'" :aide="$statistiques['justifiees'] . ' absence(s)'" />
</div>

@if($statistiques['total_absences'] === 0)
    <x-ui.carte><x-ui.vide titre="Aucune absence pour le moment" texte="Le bilan se remplira au fil des appels." /></x-ui.carte>
@else
<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <x-ui.carte titre="Absences par mois" class="lg:col-span-2">
        <x-ui.barres :donnees="$parMois" :actif="count($parMois) - 1" />
    </x-ui.carte>

    <x-ui.carte titre="Élèves les plus absents" serre>
        <ul class="{{ Ui::LIGNES }}">
            @foreach($plusAbsents as $ligne)
                <li class="flex items-center gap-3 px-5 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-gray-900 dark:text-white">{{ $ligne->eleve?->nom }} {{ $ligne->eleve?->prenom }}</p>
                        <p class="text-xs text-gray-500">{{ $classesEleves[$ligne->eleve_id] ?? '' }}@if($ligne->non_justifiees) · {{ $ligne->non_justifiees }} non justifiée(s)@endif</p>
                    </div>
                    <span class="text-sm font-semibold tabular-nums text-gray-900 dark:text-white">{{ $ligne->total }}</span>
                </li>
            @endforeach
        </ul>
    </x-ui.carte>

    <x-ui.carte titre="Par classe" class="lg:col-span-3" serre>
        <div class="overflow-x-auto">
            <table class="{{ Ui::TABLEAU }}">
                <thead class="{{ Ui::TETE }}"><tr>
                    <th class="{{ Ui::TH }}">Classe</th>
                    <th class="{{ Ui::TH }} text-right">Élèves</th>
                    <th class="{{ Ui::TH }} text-right">Absences</th>
                    <th class="{{ Ui::TH }} text-right">Par élève</th>
                    <th class="{{ Ui::TH }}">Justifiées</th>
                </tr></thead>
                <tbody class="{{ Ui::LIGNES }}">
                    @foreach($parClasse as $ligne)
                        @php $part = $ligne['total'] ? round(100 * $ligne['justifiees'] / $ligne['total']) : null; @endphp
                        <tr>
                            <td class="{{ Ui::TD }} font-medium text-gray-900 dark:text-white">{{ $ligne['classe']->nom }}</td>
                            <td class="{{ Ui::TD }} text-right tabular-nums">{{ $ligne['eleves'] }}</td>
                            <td class="{{ Ui::TD }} text-right tabular-nums"><a href="{{ route('enseignant.absences.index', ['classe_id' => $ligne['classe']->id]) }}" class="hover:text-primary-700 dark:hover:text-primary-300">{{ $ligne['total'] }}</a></td>
                            <td class="{{ Ui::TD }} text-right tabular-nums">{{ $ligne['eleves'] ? number_format($ligne['total'] / $ligne['eleves'], 1, ',', ' ') : '—' }}</td>
                            <td class="{{ Ui::TD }} w-56">
                                @if($part === null) <span class="text-gray-400">—</span> @else
                                <div class="flex items-center gap-3">
                                    <div class="h-2 flex-1 rounded-full bg-gray-100 dark:bg-white/10" aria-hidden="true"><div class="h-2 rounded-full bg-primary-500" style="width: {{ $part }}%"></div></div>
                                    <span class="w-10 text-right text-xs tabular-nums text-gray-600 dark:text-gray-400">{{ $part }} %</span>
                                </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.carte>
</div>
@endif
@endsection
