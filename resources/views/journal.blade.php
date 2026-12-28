@extends('layouts.app')

@php
    use App\Support\Ui;
    $actions = \App\Models\JournalAction::ACTIONS;
    $actifs = [
        'q' => $filtres['q'] ? 'Recherche : « ' . $filtres['q'] . ' »' : null,
        'ecole' => $plateforme && $filtres['ecole'] ? 'École : ' . ($ecoles[(int) $filtres['ecole']] ?? '') : null,
        'action' => $filtres['action'] ? 'Action : ' . ($actions[$filtres['action']] ?? $filtres['action']) : null,
        'objet' => $filtres['objet'] ? 'Sur : ' . $filtres['objet'] : null,
        'du' => $filtres['du'] ? 'Depuis le ' . \Illuminate\Support\Carbon::parse($filtres['du'])->format('d/m/Y') : null,
        'au' => $filtres['au'] ? 'Jusqu\'au ' . \Illuminate\Support\Carbon::parse($filtres['au'])->format('d/m/Y') : null,
    ];
@endphp

@section('title', 'Journal des actions')
@section('sous-titre', 'Suppressions, paiements, annulations, réductions, notes corrigées, comptes et rôles. Personne ne peut modifier ce journal depuis l\'application.')

@section('content')
<x-ui.tableau :liste="$lignes" :actifs="$actifs">
    <x-slot:outils>
        <x-ui.recherche nom="q" texte="Élève, reçu, auteur…" />
        <x-ui.filtres :actifs="count(array_filter(array_diff_key($actifs, ['q' => 1])))">
            @if($plateforme)
                <x-ui.champ label="École" nom="ecole">
                    <select id="ecole" name="ecole" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>@foreach($ecoles as $id => $nom)<option value="{{ $id }}" @selected((int) $filtres['ecole'] === $id)>{{ $nom }}</option>@endforeach</select>
                </x-ui.champ>
            @endif
            <x-ui.champ label="Action" nom="action">
                <select id="action" name="action" class="{{ Ui::CHAMP }}"><option value="">Toutes</option>@foreach($actions as $v => $l)<option value="{{ $v }}" @selected($filtres['action'] === $v)>{{ $l }}</option>@endforeach</select>
            </x-ui.champ>
            <x-ui.champ label="Sur" nom="objet">
                <select id="objet" name="objet" class="{{ Ui::CHAMP }}"><option value="">Tout</option>@foreach($objets as $o)<option @selected($filtres['objet'] === $o)>{{ $o }}</option>@endforeach</select>
            </x-ui.champ>
            <div class="grid grid-cols-2 gap-3">
                <x-ui.champ label="Du" nom="du"><input id="du" type="date" name="du" value="{{ $filtres['du'] }}" class="{{ Ui::CHAMP }}"></x-ui.champ>
                <x-ui.champ label="Au" nom="au"><input id="au" type="date" name="au" value="{{ $filtres['au'] }}" class="{{ Ui::CHAMP }}"></x-ui.champ>
            </div>
        </x-ui.filtres>
    </x-slot:outils>
    <x-slot:tete>
        <th class="{{ Ui::TH }}">Date</th>
        <th class="{{ Ui::TH }}">Auteur</th>
        @if($plateforme)<th class="{{ Ui::TH }} hidden md:table-cell">École</th>@endif
        <th class="{{ Ui::TH }}">Action</th>
        <th class="{{ Ui::TH }} hidden lg:table-cell">Détail</th>
    </x-slot:tete>
    @foreach($lignes as $l)
        <tr class="align-top hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
            <td class="{{ Ui::TD }} whitespace-nowrap">{{ $l->created_at->format('d/m/Y') }}<p class="text-xs text-gray-500">{{ $l->created_at->format('H:i') }}</p></td>
            <td class="{{ Ui::TD }}">{{ $l->auteur }}@if($l->ip)<p class="text-xs text-gray-500">{{ $l->ip }}</p>@endif</td>
            @if($plateforme)<td class="{{ Ui::TD }} hidden md:table-cell">{{ $l->etablissement?->nom ?? '—' }}</td>@endif
            <td class="{{ Ui::TD }}">
                <x-ui.badge :couleur="in_array($l->action, ['suppression', 'annulation'], true) ? 'rouge' : 'gris'">{{ $l->action_libelle }}</x-ui.badge>
                <p class="mt-1 text-xs text-gray-500">{{ $l->objet }}</p>
                <p class="mt-1 text-xs text-gray-600 lg:hidden dark:text-gray-400">{{ $l->description }}</p>
            </td>
            <td class="{{ Ui::TD }} hidden break-words lg:table-cell">{{ $l->description }}</td>
        </tr>
    @endforeach
    <x-slot:vide><x-ui.vide :titre="array_filter($actifs) ? 'Aucune action ne correspond' : 'Le journal est vide'" :texte="array_filter($actifs) ? 'Retirez un filtre.' : null" /></x-slot:vide>
</x-ui.tableau>
@endsection
