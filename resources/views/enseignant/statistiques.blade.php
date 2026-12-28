@extends('layouts.app')

@php
    use App\Support\Statistiques;
    use App\Support\Ui;
    $seuil = \App\Models\Etablissement::courant()->seuil_sur20;
    $sur20 = fn ($v) => $v === null ? '—' : Statistiques::note($v);
@endphp

@section('title', 'Mes statistiques')
@section('sous-titre', 'Les résultats de vos évaluations de l\'année en cours' . ($periode ? ', ' . $periode : '') . '.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('enseignant.absences.statistiques')">Bilan des absences</x-ui.bouton>
@endsection

@section('content')
<form method="GET" class="mb-6 flex flex-wrap items-center gap-3">
    <label for="periode" class="text-sm text-gray-600 dark:text-gray-300">Période</label>
    <div class="w-full sm:w-64"><select id="periode" name="periode" onchange="this.form.submit()" class="{{ Ui::CHAMP }}">
        <option value="">Toute l'année</option>
        @foreach($periodes as $p)<option value="{{ $p }}" @selected($periode === $p)>{{ $p }}</option>@endforeach
    </select></div>
    <noscript><x-ui.bouton genre="secondaire" type="submit">Afficher</x-ui.bouton></noscript>
</form>

<div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-ui.stat libelle="Évaluations" :valeur="$total['evaluations']" :lien="route('enseignant.evaluations.index')" />
    <x-ui.stat libelle="Notes saisies" :valeur="$total['notes']" :lien="route('enseignant.notes.index')" />
    <x-ui.stat libelle="Moyenne générale" :valeur="$sur20($total['moyenne'])" />
    <x-ui.stat libelle="Au-dessus de {{ Statistiques::note($seuil) }}" :valeur="$total['reussite'] === null ? '—' : $total['reussite'] . ' %'" aide="des notes" />
</div>

@if($lignes->isEmpty())
    <x-ui.carte><x-ui.vide titre="Aucune évaluation pour cette période" texte="Les résultats apparaîtront après vos premières notes." /></x-ui.carte>
@else
<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <x-ui.carte titre="Moyenne par classe et matière" :sous-titre="'Le trait marque ' . Statistiques::note($seuil)">
        <x-ui.lignes :donnees="$lignes->filter(fn ($l) => $l['moyenne'] !== null)->mapWithKeys(fn ($l) => [$l['classe'] . ' · ' . $l['matiere'] => $l['moyenne']])->all()" :max="20" :seuil="$seuil" :format="fn ($v) => number_format($v, 2, ',', '')" />
    </x-ui.carte>

    <x-ui.carte titre="Détail" class="lg:col-span-2" serre>
        <div class="overflow-x-auto">
            <table class="{{ Ui::TABLEAU }}">
                <thead class="{{ Ui::TETE }}"><tr>
                    <th class="{{ Ui::TH }}">Classe · matière</th>
                    <th class="{{ Ui::TH }} text-right">Éval.</th>
                    <th class="{{ Ui::TH }} text-right">Notes</th>
                    <th class="{{ Ui::TH }} text-right">Moyenne</th>
                    <th class="{{ Ui::TH }} text-right">Min – max</th>
                    <th class="{{ Ui::TH }} text-right">≥ {{ rtrim(rtrim(number_format($seuil, 2, ',', ''), '0'), ',') }}</th>
                </tr></thead>
                <tbody class="{{ Ui::LIGNES }}">
                    @foreach($lignes as $ligne)
                        <tr>
                            <td class="{{ Ui::TD }}"><p class="font-medium text-gray-900 dark:text-white">{{ $ligne['classe'] }}</p><p class="text-xs text-gray-500">{{ $ligne['matiere'] }}</p></td>
                            <td class="{{ Ui::TD }} text-right tabular-nums">{{ $ligne['evaluations'] }}</td>
                            <td class="{{ Ui::TD }} text-right tabular-nums">{{ $ligne['notes'] }}</td>
                            <td class="{{ Ui::TD }} text-right tabular-nums font-medium {{ $ligne['moyenne'] !== null && $ligne['moyenne'] < $seuil ? 'text-amber-700 dark:text-amber-400' : 'text-gray-900 dark:text-white' }}">{{ $ligne['moyenne'] === null ? '—' : number_format($ligne['moyenne'], 2, ',', '') }}</td>
                            <td class="{{ Ui::TD }} whitespace-nowrap text-right tabular-nums text-gray-500">{{ $ligne['min'] === null ? '—' : number_format($ligne['min'], 1, ',', '') . ' – ' . number_format($ligne['max'], 1, ',', '') }}</td>
                            <td class="{{ Ui::TD }} text-right tabular-nums">{{ $ligne['reussite'] === null ? '—' : $ligne['reussite'] . ' %' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.carte>
</div>
@endif
@endsection
