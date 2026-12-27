@extends('layouts.app')
@section('title', 'Vue d\'ensemble des finances')
@php $ecole = \App\Models\Etablissement::courant(); @endphp
@section('sous-titre', 'Frais attendus, encaissements et retards pour l\'année ' . $annee->nom . '.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('finances.retards', array_filter(['annee' => request('annee')]))">Retards</x-ui.bouton>
    <x-ui.bouton icone="plus" :href="route('finances.eleves', array_filter(['annee' => request('annee')]))">Encaisser un paiement</x-ui.bouton>
@endsection

@section('content')
<div class="space-y-4">
    @include('finances._onglets')

    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-ui.stat accent libelle="Encaissé" :valeur="$ecole->montant($totaux['encaisse'])"
                   :aide="$totaux['attendu'] ? 'Sur ' . $ecole->montant($totaux['attendu']) . ' attendus' : 'Aucun frais défini'" />
        <x-ui.stat libelle="Reste à payer" :valeur="$ecole->montant($totaux['reste'])" :lien="route('finances.eleves', array_filter(['annee' => request('annee')]))"
                   :aide="$totaux['taux'] !== null ? (100 - $totaux['taux']) . ' % des frais' : null" />
        <x-ui.stat libelle="En retard" :valeur="$ecole->montant($totaux['retard'])" :lien="route('finances.retards', array_filter(['annee' => request('annee')]))"
                   :ton="$totaux['retard'] > 0 ? 'alerte' : 'bon'" :aide="$totaux['retard'] > 0 ? 'Dates limites dépassées' : 'Aucun retard'" />
        <x-ui.stat libelle="Reçu ce mois" :valeur="$ecole->montant($mois)" :lien="route('finances.journal')"
                   :aide="'Dont ' . $ecole->montant($jour) . ' aujourd\'hui'" />
    </div>

    @if($totaux['attendu'] === 0)
        <x-ui.alerte type="info" titre="Aucun frais n'est encore défini pour {{ $annee->nom }}">
            <a href="{{ route('finances.tarifs', ['annee' => $annee->id]) }}" class="font-semibold underline">Créer les tarifs</a> : ils seront appliqués aux élèves déjà inscrits.
        </x-ui.alerte>
    @endif

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <x-ui.carte titre="Recouvrement" sous-titre="Part des frais déjà payée">
            @if($totaux['taux'] === null)
                <x-ui.vide titre="Rien à recouvrer" texte="Les frais apparaîtront ici dès que les tarifs seront saisis." />
            @else
                <x-ui.jauge :valeur="$totaux['taux']" libelle="encaissé" />
                <dl class="mt-5 space-y-2 text-sm">
                    <div class="flex justify-between gap-2"><dt class="flex items-center gap-2 text-gray-600"><span class="h-2.5 w-2.5 rounded-full bg-primary-600"></span>Encaissé</dt><dd class="font-medium tabular-nums text-gray-900">{{ $ecole->montant($totaux['encaisse']) }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="flex items-center gap-2 text-gray-600"><span class="h-2.5 w-2.5 rounded-full bg-gray-200"></span>Reste</dt><dd class="font-medium tabular-nums text-gray-900">{{ $ecole->montant($totaux['reste']) }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="flex items-center gap-2 text-gray-600"><span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>Dont en retard</dt><dd class="font-medium tabular-nums text-amber-700">{{ $ecole->montant($totaux['retard']) }}</dd></div>
                </dl>
            @endif
        </x-ui.carte>

        <x-ui.carte titre="Recouvrement par classe" class="xl:col-span-2" serre>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-y border-gray-100 bg-gray-50 text-xs font-medium uppercase tracking-wide text-gray-500">
                        <tr><th class="px-5 py-3">Classe</th><th class="px-4 py-3 text-right">Élèves</th><th class="px-4 py-3 text-right">Attendu</th><th class="px-4 py-3 text-right">Encaissé</th><th class="px-4 py-3 text-right">Reste</th><th class="px-5 py-3">Taux</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($classes as $c)
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3 font-medium text-gray-900">{{ $c['classe'] }}</td>
                                <td class="px-4 py-3 text-right tabular-nums text-gray-700">{{ $c['eleves'] }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-700">{{ $ecole->montant($c['attendu']) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-700">{{ $ecole->montant($c['encaisse']) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-700">{{ $ecole->montant($c['reste']) }}</td>
                                <td class="w-44 px-5 py-3">
                                    @if($c['taux'] !== null)
                                        <div class="flex items-center gap-2"><div class="h-2 flex-1 rounded-full bg-gray-100"><div class="h-2 rounded-full bg-primary-600" style="width: {{ min(100, $c['taux']) }}%"></div></div><span class="w-10 text-right tabular-nums text-gray-700">{{ $c['taux'] }} %</span></div>
                                    @else <span class="text-gray-400">–</span> @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><x-ui.vide titre="Aucun frais pour cette année" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.carte>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <x-ui.carte titre="Derniers paiements" :lien="route('finances.journal')" lien-texte="Journal de caisse">
            @forelse($derniers as $p)
                <div class="flex items-center justify-between gap-3 py-2 first:pt-0 last:pb-0 {{ $p->estAnnule() ? 'opacity-60' : '' }}">
                    <div class="min-w-0">
                        <a href="{{ route('finances.eleves.show', ['eleve' => $p->eleve_id, 'annee' => $p->annee_scolaire_id]) }}" class="block truncate text-sm font-medium text-gray-900 hover:underline">{{ $p->eleve?->nom_complet }}</a>
                        <p class="text-xs text-gray-500">{{ $p->numero }} · {{ $p->date_paiement->format('d/m/Y') }}</p>
                    </div>
                    @if($p->estAnnule())
                        <x-ui.badge couleur="rouge">Annulé</x-ui.badge>
                    @else
                        <span class="whitespace-nowrap text-sm font-semibold tabular-nums text-gray-900">{{ $ecole->montant($p->montant) }}</span>
                    @endif
                </div>
            @empty
                <x-ui.vide titre="Aucun paiement enregistré" />
            @endforelse
        </x-ui.carte>

        @if(auth()->user()->isAdmin())
            <x-ui.carte titre="Réglages des paiements" sous-titre="Relances et blocages appliqués à toute l'école" class="xl:col-span-2">
                <form method="POST" action="{{ route('finances.reglages') }}" class="space-y-4">
                    @csrf @method('PUT')
                    <div>
                        <label for="relance_jours" class="mb-1 block text-sm font-medium text-gray-700">Relance automatique des parents</label>
                        <div class="flex flex-wrap items-center gap-2 text-sm text-gray-600">
                            <input id="relance_jours" name="relance_jours" type="number" min="1" max="90" value="{{ old('relance_jours', $ecole->relance_jours) }}" class="{{ \App\Support\Ui::CHAMP }} w-24">
                            jours après la date limite. Laissez vide pour ne pas relancer.
                        </div>
                    </div>
                    <label class="flex items-start gap-3 text-sm text-gray-700"><input type="checkbox" name="bloquer_bulletin" value="1" @checked($ecole->bloquer_bulletin) class="mt-0.5 h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500"> Cacher les bulletins aux parents et aux élèves tant qu'une tranche est en retard</label>
                    <label class="flex items-start gap-3 text-sm text-gray-700"><input type="checkbox" name="bloquer_reinscription" value="1" @checked($ecole->bloquer_reinscription) class="mt-0.5 h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500"> Refuser la réinscription tant que les années précédentes ne sont pas réglées</label>
                    <x-ui.bouton type="submit">Enregistrer les réglages</x-ui.bouton>
                </form>
            </x-ui.carte>
        @endif
    </div>
</div>
@endsection
