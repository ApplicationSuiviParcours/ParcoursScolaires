@extends('layouts.app')
@section('title', 'Journal de caisse')
@php $ecole = \App\Models\Etablissement::courant(); $champ = 'px-3 py-2 border border-gray-300 rounded-lg text-sm text-gray-900 bg-white'; @endphp
@section('content')
<div class="space-y-6">
    @include('finances._onglets')
    <form method="GET" class="flex flex-wrap items-end gap-3 text-sm text-gray-700 dark:text-gray-300">
        <label>Du<br><input type="date" name="du" value="{{ $filtres['du'] }}" class="{{ $champ }}"></label>
        <label>Au<br><input type="date" name="au" value="{{ $filtres['au'] }}" class="{{ $champ }}"></label>
        <label>Mode<br><select name="mode" class="{{ $champ }}"><option value="">Tous</option>@foreach(\App\Models\Paiement::MODES as $v => $l)<option value="{{ $v }}" @selected($filtres['mode'] === $v)>{{ $l }}</option>@endforeach</select></label>
        <label>Caissier<br><select name="caissier" class="{{ $champ }}"><option value="">Tous</option>@foreach($caissiers as $c)<option @selected($filtres['caissier'] === $c)>{{ $c }}</option>@endforeach</select></label>
        <button class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">Afficher</button>
        <span class="sm:ml-auto flex gap-2">
            <a href="{{ route('finances.journal.exporter', ['format' => 'excel'] + array_filter($filtres)) }}" class="px-4 py-2 font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">Excel</a>
            <a href="{{ route('finances.journal.exporter', ['format' => 'pdf'] + array_filter($filtres)) }}" class="px-4 py-2 font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">PDF</a>
        </span>
    </form>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 text-sm text-gray-800">
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4"><p class="text-gray-600">Total encaissé, hors annulations</p><p class="mt-1 text-2xl font-bold text-gray-900 tabular-nums">{{ $ecole->montant($total) }}</p></div>
        @foreach(['Par mode de paiement' => [$parMode, 'mode'], 'Par caissier' => [$parCaissier, 'caissier']] as $titre => [$lignes, $cle])
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-4"><p class="text-gray-600">{{ $titre }}</p>
                @forelse($lignes as $l)<p class="mt-1 flex justify-between gap-3"><span>{{ $cle === 'mode' ? (\App\Models\Paiement::MODES[$l->mode] ?? $l->mode) : $l->caissier }} ({{ $l->nombre }})</span><strong class="tabular-nums whitespace-nowrap">{{ $ecole->montant($l->total) }}</strong></p>@empty<p class="mt-1">—</p>@endforelse
            </div>
        @endforeach
    </div>
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left text-gray-800">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase"><tr><th class="px-4 py-3">Reçu</th><th class="px-4 py-3">Date</th><th class="px-4 py-3">Élève</th><th class="px-4 py-3">Mode</th><th class="px-4 py-3">Caissier</th><th class="px-4 py-3 text-right">Montant</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($paiements as $p)
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap"><a href="{{ route('finances.paiements.recu', $p) }}" target="_blank" class="text-blue-900 font-medium hover:underline">{{ $p->numero }}</a> <a href="{{ route('finances.paiements.recu', ['paiement' => $p, 'format' => 'ticket']) }}" target="_blank" class="ml-1 text-xs text-gray-600 hover:underline" title="Ticket pour imprimante de caisse (80 mm)">ticket</a>@if($p->estAnnule())<p class="text-xs font-semibold text-red-700">Annulé : {{ $p->motif_annulation }}</p>@endif</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $p->date_paiement->format('d/m/Y') }}</td>
                        <td class="px-4 py-3"><a href="{{ route('finances.eleves.show', ['eleve' => $p->eleve_id, 'annee' => $p->annee_scolaire_id]) }}" class="hover:underline">{{ $p->eleve?->nom_complet }}</a></td>
                        <td class="px-4 py-3">{{ $p->mode_libelle }}@if($p->reference)<p class="text-xs text-gray-600">{{ $p->reference }}</p>@endif</td>
                        <td class="px-4 py-3">{{ $p->caissier }}</td>
                        <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap font-semibold {{ $p->estAnnule() ? 'line-through text-gray-500' : '' }}">{{ $ecole->montant($p->montant) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-gray-600">Aucun paiement sur cette période.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $paiements->links() }}
</div>
@endsection
