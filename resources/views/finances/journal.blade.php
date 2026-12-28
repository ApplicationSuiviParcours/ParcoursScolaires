@extends('layouts.app')

@php
    use App\Support\Ui;
    $ecole = \App\Models\Etablissement::courant();
    $modes = \App\Models\Paiement::MODES;
    $actifs = [
        'du' => $filtres['du'] ? 'Depuis le ' . \Illuminate\Support\Carbon::parse($filtres['du'])->format('d/m/Y') : null,
        'au' => $filtres['au'] ? 'Jusqu\'au ' . \Illuminate\Support\Carbon::parse($filtres['au'])->format('d/m/Y') : null,
        'mode' => $filtres['mode'] ? 'Mode : ' . ($modes[$filtres['mode']] ?? $filtres['mode']) : null,
        'caissier' => $filtres['caissier'] ? 'Caissier : ' . $filtres['caissier'] : null,
    ];
@endphp

@section('title', 'Journal de caisse')
@section('sous-titre', 'Tous les paiements reçus, avec leur reçu. Un paiement annulé reste visible, barré.')
@section('actions')
    <x-ui.bouton genre="secondaire" icone="export" :href="route('finances.journal.exporter', ['format' => 'excel'] + array_filter($filtres))">Excel</x-ui.bouton>
    <x-ui.bouton genre="secondaire" icone="export" :href="route('finances.journal.exporter', ['format' => 'pdf'] + array_filter($filtres))">PDF</x-ui.bouton>
@endsection

@section('content')
<div class="space-y-4">
    @include('finances._onglets')

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <x-ui.stat accent libelle="Total encaissé" :valeur="$ecole->montant($total)" aide="Hors paiements annulés" />
        @foreach(['Par mode de paiement' => [$parMode, 'mode'], 'Par caissier' => [$parCaissier, 'caissier']] as $titre => [$lignes, $cle])
            <x-ui.carte :titre="$titre">
                <ul class="space-y-2 text-sm">
                    @forelse($lignes as $l)
                        <li class="flex justify-between gap-3"><span class="text-gray-600 dark:text-gray-400">{{ $cle === 'mode' ? ($modes[$l->mode] ?? $l->mode) : $l->caissier }} <span class="text-gray-400">({{ $l->nombre }})</span></span><span class="whitespace-nowrap font-medium tabular-nums text-gray-900 dark:text-white">{{ $ecole->montant($l->total) }}</span></li>
                    @empty
                        <li class="text-gray-400">—</li>
                    @endforelse
                </ul>
            </x-ui.carte>
        @endforeach
    </div>

    <x-ui.tableau :liste="$paiements" :actifs="$actifs">
        <x-slot:outils>
            <span class="text-sm text-gray-500">{{ $paiements->total() }} paiement(s)</span>
            <x-ui.filtres :actifs="count(array_filter($actifs))">
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.champ label="Du" nom="du"><input id="du" type="date" name="du" value="{{ $filtres['du'] }}" class="{{ Ui::CHAMP }}"></x-ui.champ>
                    <x-ui.champ label="Au" nom="au"><input id="au" type="date" name="au" value="{{ $filtres['au'] }}" class="{{ Ui::CHAMP }}"></x-ui.champ>
                </div>
                <x-ui.champ label="Mode" nom="mode">
                    <select id="mode" name="mode" class="{{ Ui::CHAMP }}"><option value="">Tous</option>@foreach($modes as $v => $l)<option value="{{ $v }}" @selected($filtres['mode'] === $v)>{{ $l }}</option>@endforeach</select>
                </x-ui.champ>
                <x-ui.champ label="Caissier" nom="caissier">
                    <select id="caissier" name="caissier" class="{{ Ui::CHAMP }}"><option value="">Tous</option>@foreach($caissiers as $c)<option @selected($filtres['caissier'] === $c)>{{ $c }}</option>@endforeach</select>
                </x-ui.champ>
            </x-ui.filtres>
        </x-slot:outils>
        <x-slot:tete>
            <th class="{{ Ui::TH }}">Reçu</th>
            <th class="{{ Ui::TH }}">Élève</th>
            <th class="{{ Ui::TH }} hidden md:table-cell">Mode</th>
            <th class="{{ Ui::TH }} hidden lg:table-cell">Caissier</th>
            <th class="{{ Ui::TH }} text-right">Montant</th>
        </x-slot:tete>
        @foreach($paiements as $p)
            <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                <td class="{{ Ui::TD }} whitespace-nowrap">
                    <a href="{{ route('finances.paiements.recu', $p) }}" target="_blank" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $p->numero }}</a>
                    <a href="{{ route('finances.paiements.recu', ['paiement' => $p, 'format' => 'ticket']) }}" target="_blank" class="ml-1 text-xs text-gray-500 hover:underline" title="Ticket pour imprimante de caisse (80 mm)">ticket</a>
                    <p class="text-xs text-gray-500">{{ $p->date_paiement->format('d/m/Y') }}</p>
                    @if($p->estAnnule())<p class="mt-1 text-xs font-medium text-red-600 dark:text-red-400">Annulé : {{ $p->motif_annulation }}</p>@endif
                </td>
                <td class="{{ Ui::TD }}"><a href="{{ route('finances.eleves.show', ['eleve' => $p->eleve_id, 'annee' => $p->annee_scolaire_id]) }}" class="hover:text-primary-700">{{ $p->eleve?->nom_complet }}</a></td>
                <td class="{{ Ui::TD }} hidden md:table-cell">{{ $p->mode_libelle }}@if($p->reference)<p class="text-xs text-gray-500">{{ $p->reference }}</p>@endif</td>
                <td class="{{ Ui::TD }} hidden lg:table-cell">{{ $p->caissier }}</td>
                <td class="{{ Ui::TD }} whitespace-nowrap text-right font-medium tabular-nums {{ $p->estAnnule() ? 'text-gray-400 line-through' : 'text-gray-900 dark:text-white' }}">{{ $ecole->montant($p->montant) }}</td>
            </tr>
        @endforeach
        <x-slot:vide><x-ui.vide titre="Aucun paiement sur cette période" :texte="array_filter($actifs) ? 'Élargissez les dates ou retirez un filtre.' : null" /></x-slot:vide>
    </x-ui.tableau>
</div>
@endsection
