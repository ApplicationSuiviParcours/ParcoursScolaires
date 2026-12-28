@extends('layouts.app')
@section('title', $eleve->nom_complet)
@php
    $ecole = \App\Models\Etablissement::courant();
    $champ = 'w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-900 bg-white';
    $admin = auth()->user()->isAdmin();
@endphp
@section('content')
<div class="space-y-6">
    @include('finances._onglets')
    <p class="text-sm text-gray-700 dark:text-gray-300">{{ $eleve->matricule }}, {{ $inscription?->classe?->nom ?? 'non inscrit cette année' }}, {{ $annee->nom }}@if($admin) · <a href="{{ route('admin.eleves.show', $eleve) }}" class="font-medium text-primary-700 hover:underline dark:text-primary-300">Fiche de l'élève</a>@endif</p>

    @if(session('recu'))
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('finances.paiements.recu', session('recu')) }}" target="_blank" class="inline-block px-4 py-2.5 bg-primary-600 text-white text-sm font-semibold rounded-full hover:bg-primary-700">Ouvrir le reçu à imprimer</a>
            <a href="{{ route('finances.paiements.recu', ['paiement' => session('recu'), 'format' => 'ticket']) }}" target="_blank" class="{{ \App\Support\Ui::bouton('secondaire') }}" title="Imprimante de caisse, rouleau de 80 mm">Ticket 80 mm</a>
            <a href="{{ route('finances.paiements.recu', ['paiement' => session('recu'), 'format' => 'ticket58']) }}" target="_blank" class="{{ \App\Support\Ui::bouton('secondaire') }}" title="Petite imprimante de caisse, rouleau de 58 mm">Ticket 58 mm</a>
        </div>
    @endif

    @include('finances._chiffres', ['chiffres' => array_filter([
        'Total dû' => $ecole->montant($situation['du']), 'Versé' => $ecole->montant($situation['paye']), 'Reste à payer' => $ecole->montant($situation['reste']), 'En retard' => $ecole->montant($situation['retard']),
        'Réductions' => $situation['reduction'] ? $ecole->montant($situation['reduction']) : null, 'Avance' => $situation['avance'] > 0 ? $ecole->montant($situation['avance']) : null,
    ])])

    <div class="grid grid-cols-1 2xl:grid-cols-3 gap-6 items-start">
        <div class="2xl:col-span-2 space-y-6">
            <section class="bg-white rounded-xl border border-gray-200 shadow-sm" x-data="{ reduire: null }">
                <h2 class="px-5 py-4 text-base font-bold text-gray-900 border-b border-gray-200">Frais</h2>
                @error('frais')<p class="px-5 pt-3 text-sm text-red-600">{{ $message }}</p>@enderror
                @foreach($errors->reduction->all() as $m)<p class="px-5 pt-3 text-sm text-red-600">{{ $m }}</p>@endforeach
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-gray-800">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-700"><tr><th class="px-4 py-3">Frais</th><th class="px-4 py-3">Date limite</th><th class="px-4 py-3 text-right">Montant</th><th class="px-4 py-3 text-right">Reste</th><th class="px-4 py-3">État</th><th class="px-4 py-3"><span class="sr-only">Actions</span></th></tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($situation['lignes'] as $f)
                                <tr>
                                    <td class="px-4 py-3 font-medium">{{ $f->libelle }}@if($f->reduction)<p class="text-xs text-gray-600">Réduction de {{ $ecole->montant($f->reduction) }} : {{ $f->motif_reduction }} ({{ $f->reduction_par }})</p>@endif</td>
                                    <td class="px-4 py-3 whitespace-nowrap">{{ $f->date_limite->format('d/m/Y') }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ $ecole->montant($f->montant_net) }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap font-semibold">{{ $ecole->montant($f->reste) }}</td>
                                    <td class="px-4 py-3">@include('finances._statut', ['frais' => $f])</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        @if($admin)<button type="button" @click="reduire = reduire === {{ $f->id }} ? null : {{ $f->id }}" class="text-blue-900 font-medium hover:underline">Réduction</button>@endif
                                        @if($f->montant_paye === 0 && ($f->ponctuel || !$f->typeFrais->obligatoire))
                                            <form method="POST" action="{{ route('finances.frais.retirer', $f) }}" class="inline ml-2" onsubmit="return confirm('Retirer ce frais ?')">@csrf @method('DELETE')<button class="text-red-700 font-medium hover:underline">Retirer</button></form>
                                        @endif
                                    </td>
                                </tr>
                                @if($admin)
                                    <tr x-show="reduire === {{ $f->id }}" x-cloak class="bg-gray-50"><td colspan="6" class="px-4 py-3">
                                        <form method="POST" action="{{ route('finances.frais.reduire', $f) }}" class="flex flex-col sm:flex-row gap-2 sm:items-end">
                                            @csrf @method('PUT')
                                            <div><label for="r{{ $f->id }}" class="block mb-1 text-xs font-semibold text-gray-700">Réduction sur {{ $ecole->montant($f->montant) }}</label><input id="r{{ $f->id }}" name="reduction" type="number" min="0" max="{{ $f->montant }}" value="{{ $f->reduction }}" required class="{{ $champ }}"></div>
                                            <div class="flex-1"><label for="mo{{ $f->id }}" class="block mb-1 text-xs font-semibold text-gray-700">Motif</label><input id="mo{{ $f->id }}" name="motif_reduction" value="{{ $f->motif_reduction }}" maxlength="255" placeholder="Fratrie, enfant du personnel, bourse…" class="{{ $champ }}"></div>
                                            <button class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">Appliquer</button>
                                        </form>
                                    </td></tr>
                                @endif
                            @empty
                                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-600">Aucun frais. Vérifiez qu'un tarif existe pour sa classe.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="bg-white rounded-xl border border-gray-200 shadow-sm" x-data="{ annuler: null }">
                <h2 class="px-5 py-4 text-base font-bold text-gray-900 border-b border-gray-200">Versements</h2>
                @foreach($errors->annulation->all() as $m)<p class="px-5 pt-3 text-sm text-red-600">{{ $m }}</p>@endforeach
                <ul class="divide-y divide-gray-100 text-sm text-gray-800">
                    @forelse($situation['paiements'] as $p)
                        <li class="px-5 py-3">
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                                <span class="font-semibold tabular-nums {{ $p->estAnnule() ? 'line-through text-gray-500' : '' }}">{{ $ecole->montant($p->montant) }}</span>
                                <span>{{ $p->date_paiement->format('d/m/Y') }}, {{ $p->mode_libelle }}{{ $p->reference ? " ($p->reference)" : '' }}</span>
                                <span class="text-gray-600">{{ $p->numero }}, reçu par {{ $p->caissier }}</span>
                                <span class="ml-auto whitespace-nowrap">
                                    <a href="{{ route('finances.paiements.recu', $p) }}" target="_blank" class="text-blue-900 font-medium hover:underline">Reçu</a>
                                    <a href="{{ route('finances.paiements.recu', ['paiement' => $p, 'format' => 'ticket']) }}" target="_blank" class="ml-3 text-blue-900 font-medium hover:underline" title="Imprimante de caisse, 80 mm">Ticket</a>
                                    <a href="{{ route('finances.paiements.recu', ['paiement' => $p, 'format' => 'ticket58']) }}" target="_blank" class="ml-1 text-xs text-gray-600 hover:underline" title="Petite imprimante de caisse">58 mm</a>
                                    @if($admin && !$p->estAnnule())<button type="button" @click="annuler = annuler === {{ $p->id }} ? null : {{ $p->id }}" class="ml-3 text-red-700 font-medium hover:underline">Annuler</button>@endif
                                </span>
                            </div>
                            @if($p->estAnnule())<p class="mt-1 text-red-700">Annulé le {{ $p->annule_le->format('d/m/Y à H:i') }} par {{ $p->annule_par }} : {{ $p->motif_annulation }}</p>@endif
                            @if($admin && !$p->estAnnule())
                                <form x-show="annuler === {{ $p->id }}" x-cloak method="POST" action="{{ route('finances.paiements.annuler', $p) }}" class="mt-2 flex flex-col sm:flex-row gap-2">
                                    @csrf @method('PATCH')
                                    <input name="motif" required minlength="5" maxlength="255" aria-label="Motif de l'annulation" placeholder="Motif de l'annulation" class="{{ $champ }}">
                                    <button class="px-4 py-2.5 text-sm font-semibold bg-primary-600 text-white rounded-full hover:bg-primary-700 whitespace-nowrap">Confirmer l'annulation</button>
                                </form>
                            @endif
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-gray-600">Aucun versement.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        <div class="order-first 2xl:order-none grid grid-cols-1 md:grid-cols-2 2xl:grid-cols-1 gap-6 items-start">
            <form id="encaisser" method="POST" action="{{ route('finances.paiements.store', ['eleve' => $eleve, 'annee' => $annee->id]) }}" class="scroll-mt-32 bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4" x-data="{ mode: @js(old('mode', 'especes')), envoi: false }" @submit="envoi = true">
                @csrf
                <input type="hidden" name="cle_saisie" value="{{ $cle }}">
                <h2 class="text-base font-bold text-gray-900">Encaisser un versement</h2>
                @foreach(array_unique(array_merge($errors->paiement->all(), $errors->get('montant'))) as $m)<p class="text-sm text-red-600">{{ $m }}</p>@endforeach
                <div><label for="montant" class="block mb-1 text-sm font-semibold text-gray-700">Montant ({{ $ecole->monnaie }})</label><input id="montant" name="montant" type="number" min="1" step="1" required value="{{ old('cle_saisie') ? old('montant') : '' }}" class="{{ $champ }}"><p class="mt-1 text-xs text-gray-600">Réparti d'abord sur la tranche la plus ancienne.</p></div>
                <div><label for="date_paiement" class="block mb-1 text-sm font-semibold text-gray-700">Date</label><input id="date_paiement" name="date_paiement" type="date" required max="{{ today()->toDateString() }}" value="{{ old('date_paiement', today()->toDateString()) }}" class="{{ $champ }}"></div>
                <div><label for="mode" class="block mb-1 text-sm font-semibold text-gray-700">Mode de paiement</label><select id="mode" name="mode" x-model="mode" class="{{ $champ }}">@foreach(\App\Models\Paiement::MODES as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
                <div x-show="mode !== 'especes'"><label for="reference" class="block mb-1 text-sm font-semibold text-gray-700">Référence</label><input id="reference" name="reference" maxlength="100" :required="mode !== 'especes'" value="{{ old('reference') }}" class="{{ $champ }}"></div>
                <div><label for="payeur" class="block mb-1 text-sm font-semibold text-gray-700">Versé par</label><input id="payeur" name="payeur" maxlength="150" value="{{ old('payeur') }}" class="{{ $champ }}"></div>
                <label class="flex items-start gap-2 text-sm text-gray-700"><input type="checkbox" name="avance" value="1" @checked(old('avance')) class="mt-0.5 rounded border-gray-300"> Accepter une avance si le montant dépasse le reste dû</label>
                <button :disabled="envoi" class="w-full disabled:opacity-60 inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">Enregistrer le versement</button>
            </form>

            <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-5">
                <h2 class="text-base font-bold text-gray-900">Ajouter un frais</h2>
                @foreach(array_unique(array_merge($errors->frais->all(), $errors->get('type_frais_id'))) as $m)<p class="text-sm text-red-600">{{ $m }}</p>@endforeach
                @if($inscription && $types->where('obligatoire', false)->isNotEmpty())
                    <form method="POST" action="{{ route('finances.eleves.souscrire', ['eleve' => $eleve, 'annee' => $annee->id]) }}" class="space-y-2">
                        @csrf
                        <label for="facultatif" class="block text-sm font-semibold text-gray-700">Frais facultatif, au tarif de l'école</label>
                        <select id="facultatif" name="type_frais_id" class="{{ $champ }}">@foreach($types->where('obligatoire', false) as $t)<option value="{{ $t->id }}">{{ $t->nom }}</option>@endforeach</select>
                        <button class="px-4 py-2 text-sm font-semibold border border-blue-900 text-blue-900 rounded-lg hover:bg-blue-50">Ajouter</button>
                    </form>
                @endif
                @if($types->isNotEmpty())
                    <form method="POST" action="{{ route('finances.eleves.ponctuel', ['eleve' => $eleve, 'annee' => $annee->id]) }}" class="space-y-2">
                        @csrf
                        <p class="text-sm font-semibold text-gray-700">Frais propre à cet élève</p>
                        <select name="type_frais_id" aria-label="Type de frais" class="{{ $champ }}">@foreach($types as $t)<option value="{{ $t->id }}">{{ $t->nom }}</option>@endforeach</select>
                        <input name="libelle" required maxlength="150" aria-label="Libellé" placeholder="Libellé, exemple : Livre perdu" class="{{ $champ }}">
                        <input name="montant" type="number" min="1" required aria-label="Montant" placeholder="Montant" class="{{ $champ }}">
                        <input name="date_limite" type="date" required aria-label="Date limite" class="{{ $champ }}">
                        <button class="px-4 py-2 text-sm font-semibold border border-blue-900 text-blue-900 rounded-lg hover:bg-blue-50">Ajouter</button>
                    </form>
                @else
                    <p class="text-sm text-gray-700">Créez d'abord les frais de l'école dans l'onglet Tarifs.</p>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection
