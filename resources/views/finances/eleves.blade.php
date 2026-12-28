@extends('layouts.app')

@php
    use App\Support\Ui;
    $ecole = \App\Models\Etablissement::courant();
    $actifs = [
        'q' => request('q') ? 'Recherche : « ' . request('q') . ' »' : null,
        'classe' => request('classe') ? 'Classe : ' . $classes->firstWhere('id', request()->integer('classe'))?->nom : null,
        'etat' => ['retard' => 'En retard', 'solde' => 'Tout réglé'][request('etat')] ?? null,
    ];
@endphp

@section('title', 'Situation des élèves')
@section('sous-titre', 'Ce que chaque élève doit et a versé pour l\'année ' . $annee->nom . '. Ouvrez un élève pour encaisser un paiement.')

@section('content')
<div class="space-y-4">
    @include('finances._onglets')

    <x-ui.tableau :liste="$eleves" :actifs="$actifs">
        <x-slot:outils>
            <input type="hidden" name="annee" value="{{ $annee->id }}">
            <x-ui.recherche nom="q" texte="Nom, prénom ou matricule…" />
            <x-ui.filtres :actifs="count(array_filter(array_diff_key($actifs, ['q' => 1])))">
                <x-ui.champ label="Classe" nom="classe">
                    <select id="classe" name="classe" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>@foreach($classes as $c)<option value="{{ $c->id }}" @selected(request()->integer('classe') === $c->id)>{{ $c->nom }}</option>@endforeach</select>
                </x-ui.champ>
                <x-ui.champ label="État" nom="etat">
                    <select id="etat" name="etat" class="{{ Ui::CHAMP }}"><option value="">Tous</option><option value="retard" @selected(request('etat') === 'retard')>En retard</option><option value="solde" @selected(request('etat') === 'solde')>Tout réglé</option></select>
                </x-ui.champ>
            </x-ui.filtres>
        </x-slot:outils>
        <x-slot:tete>
            <th class="{{ Ui::TH }}">Élève</th>
            <th class="{{ Ui::TH }} hidden md:table-cell">Classe</th>
            <th class="{{ Ui::TH }} hidden text-right lg:table-cell">Dû</th>
            <th class="{{ Ui::TH }} hidden text-right lg:table-cell">Versé</th>
            <th class="{{ Ui::TH }} text-right">Reste</th>
            <th class="{{ Ui::TH }} text-right">En retard</th>
        </x-slot:tete>
        @foreach($eleves as $e)
            <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                <td class="{{ Ui::TD }}">
                    <a href="{{ route('finances.eleves.show', ['eleve' => $e, 'annee' => $annee->id]) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $e->nom_complet }}</a>
                    <p class="text-xs text-gray-500">{{ $e->matricule }}</p>
                </td>
                <td class="{{ Ui::TD }} hidden md:table-cell">{{ $e->inscriptions->first(fn ($i) => $i->estActive())?->classe?->nom ?? 'Parti' }}</td>
                <td class="{{ Ui::TD }} hidden whitespace-nowrap text-right tabular-nums lg:table-cell">{{ $ecole->montant($e->du) }}</td>
                <td class="{{ Ui::TD }} hidden whitespace-nowrap text-right tabular-nums lg:table-cell">{{ $ecole->montant($e->paye) }}</td>
                <td class="{{ Ui::TD }} whitespace-nowrap text-right font-medium tabular-nums text-gray-900 dark:text-white">{{ $e->du - $e->paye > 0 ? $ecole->montant($e->du - $e->paye) : 'Soldé' }}</td>
                <td class="{{ Ui::TD }} whitespace-nowrap text-right tabular-nums">@if($e->retard > 0)<span class="font-medium text-red-600 dark:text-red-400">{{ $ecole->montant($e->retard) }}</span>@else<span class="text-gray-400">—</span>@endif</td>
            </tr>
        @endforeach
        <x-slot:vide><x-ui.vide :titre="array_filter($actifs) ? 'Aucun élève ne correspond' : 'Aucun élève'" :texte="array_filter($actifs) ? 'Retirez un filtre.' : null" /></x-slot:vide>
    </x-ui.tableau>
</div>
@endsection
