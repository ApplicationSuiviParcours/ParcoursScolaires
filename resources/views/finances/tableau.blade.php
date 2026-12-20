@extends('layouts.app')
@section('title', 'Finances')
@php $ecole = \App\Models\Etablissement::courant(); @endphp
@section('content')
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-6">
    @include('finances._onglets')
    @include('finances._chiffres', ['chiffres' => [
        'Attendu' => $ecole->montant($totaux['attendu']),
        'Encaissé' => $ecole->montant($totaux['encaisse']),
        'Reste à payer' => $ecole->montant($totaux['reste']),
        'En retard' => $ecole->montant($totaux['retard']),
        "Reçu aujourd'hui" => $ecole->montant($jour),
        'Reçu ce mois' => $ecole->montant($mois),
    ]])

    @if($totaux['attendu'] === 0)
        <div class="bg-blue-50 border border-blue-200 rounded-xl p-5 text-sm text-blue-900">
            Aucun frais n'est encore défini pour {{ $annee->nom }}.
            <a href="{{ route('finances.tarifs', ['annee' => $annee->id]) }}" class="font-semibold underline">Créer les tarifs</a> : ils seront appliqués aux élèves déjà inscrits.
        </div>
    @endif

    <div class="grid grid-cols-1 2xl:grid-cols-3 gap-6">
        <section class="2xl:col-span-2 bg-white rounded-xl border border-gray-200 shadow-sm">
            <h2 class="px-5 py-4 text-base font-bold text-gray-900 border-b border-gray-200">Recouvrement par classe</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-gray-800">
                    <thead class="bg-gray-50 text-xs uppercase text-gray-700"><tr>
                        <th class="px-4 py-3">Classe</th><th class="px-4 py-3 text-right">Élèves</th><th class="px-4 py-3 text-right">Attendu</th><th class="px-4 py-3 text-right">Encaissé</th><th class="px-4 py-3 text-right">Reste</th><th class="px-4 py-3">Taux</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($classes as $c)
                            <tr>
                                <td class="px-4 py-3 font-semibold">{{ $c['classe'] }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $c['eleves'] }}</td>
                                <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ $ecole->montant($c['attendu']) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ $ecole->montant($c['encaisse']) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ $ecole->montant($c['reste']) }}</td>
                                <td class="px-4 py-3 w-40">
                                    @if($c['taux'] !== null)
                                        <div class="flex items-center gap-2"><div class="flex-1 h-2 bg-gray-200 rounded-full"><div class="h-2 bg-green-600 rounded-full" style="width: {{ min(100, $c['taux']) }}%"></div></div><span class="tabular-nums">{{ $c['taux'] }} %</span></div>
                                    @else — @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-gray-600">Aucun frais pour cette année.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="bg-white rounded-xl border border-gray-200 shadow-sm">
            <h2 class="px-5 py-4 text-base font-bold text-gray-900 border-b border-gray-200">Derniers paiements</h2>
            <ul class="divide-y divide-gray-100 text-sm">
                @forelse($derniers as $p)
                    <li class="px-5 py-3 flex justify-between gap-3 {{ $p->estAnnule() ? 'text-gray-500 line-through' : 'text-gray-800' }}">
                        <span><a href="{{ route('finances.eleves.show', ['eleve' => $p->eleve_id, 'annee' => $p->annee_scolaire_id]) }}" class="font-semibold text-blue-900 hover:underline">{{ $p->eleve?->nom_complet }}</a><br><span class="text-xs text-gray-600">{{ $p->numero }}, {{ $p->date_paiement->format('d/m/Y') }}</span></span>
                        <span class="font-semibold tabular-nums whitespace-nowrap">{{ $ecole->montant($p->montant) }}</span>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-gray-600">Aucun paiement enregistré.</li>
                @endforelse
            </ul>
        </section>
    </div>

    @if(auth()->user()->isAdmin())
        <form method="POST" action="{{ route('finances.reglages') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4">
            @csrf @method('PUT')
            <h2 class="text-base font-bold text-gray-900">Réglages des paiements</h2>
            <div>
                <label for="relance_jours" class="block mb-1 text-sm font-semibold text-gray-700">Relance automatique des parents</label>
                <div class="flex items-center gap-2 text-sm text-gray-700"><input id="relance_jours" name="relance_jours" type="number" min="1" max="90" value="{{ old('relance_jours', $ecole->relance_jours) }}" class="w-24 px-3 py-2 border border-gray-300 rounded-lg text-gray-900 bg-white"> jours après la date limite. Vide : pas de relance automatique.</div>
            </div>
            <label class="flex items-start gap-2 text-sm text-gray-700"><input type="checkbox" name="bloquer_bulletin" value="1" @checked($ecole->bloquer_bulletin) class="mt-0.5 rounded border-gray-300"> Cacher les bulletins aux parents et aux élèves tant qu'une tranche est en retard</label>
            <label class="flex items-start gap-2 text-sm text-gray-700"><input type="checkbox" name="bloquer_reinscription" value="1" @checked($ecole->bloquer_reinscription) class="mt-0.5 rounded border-gray-300"> Refuser la réinscription tant que les années précédentes ne sont pas réglées</label>
            <button class="px-5 py-2.5 text-sm font-semibold bg-blue-900 text-white rounded-lg hover:bg-blue-800">Enregistrer</button>
        </form>
    @endif
</div>
@endsection
