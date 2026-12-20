@extends('layouts.app')
@section('title', 'Paiements')
@php
    $ecole = \App\Models\Etablissement::courant();
    $recu = fn ($p) => $espaceParent ? route('parent.enfant.recu', [$eleve->id, $p->id]) : route('eleve.recu', $p->id);
@endphp
@section('content')
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">{{ $eleve->nom_complet }}</h2>
        @if($annees->count() > 1)
            <form method="GET"><label class="text-sm text-gray-700 dark:text-gray-300">Année scolaire <select name="annee" onchange="this.form.submit()" class="ml-1 px-3 py-2 border border-gray-300 rounded-lg text-sm text-gray-900 bg-white">@foreach($annees as $a)<option value="{{ $a->id }}" @selected($a->id === $annee->id)>{{ $a->nom }}</option>@endforeach</select></label></form>
        @endif
    </div>
    @if(!$situation || ($situation['lignes']->isEmpty() && $situation['paiements']->isEmpty()))
        <p class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 text-sm text-gray-700">Aucun frais n'est enregistré{{ $annee ? " pour $annee->nom" : '' }}.</p>
    @else
        @include('finances._chiffres', ['chiffres' => array_filter(['Total' => $ecole->montant($situation['du']), 'Versé' => $ecole->montant($situation['paye']), 'Reste à payer' => $ecole->montant($situation['reste']), 'En retard' => $ecole->montant($situation['retard']), 'Avance' => $situation['avance'] > 0 ? $ecole->montant($situation['avance']) : null])])
        <section class="bg-white rounded-xl border border-gray-200 shadow-sm">
            <h3 class="px-5 py-4 text-base font-bold text-gray-900 border-b border-gray-200">Frais</h3>
            <ul class="divide-y divide-gray-100 text-sm text-gray-800">
                @foreach($situation['lignes'] as $f)
                    <li class="px-5 py-3 flex flex-wrap items-center gap-x-4 gap-y-1">
                        <span class="font-semibold flex-1 min-w-[10rem]">{{ $f->libelle }}<span class="block text-xs font-normal text-gray-600">Avant le {{ $f->date_limite->format('d/m/Y') }}{{ $f->reduction ? ', réduction de ' . $ecole->montant($f->reduction) : '' }}</span></span>
                        <span class="text-right tabular-nums">{{ $ecole->montant($f->montant_net) }}@if($f->reste && $f->reste !== $f->montant_net)<span class="block text-xs text-gray-600">Reste {{ $ecole->montant($f->reste) }}</span>@endif</span>
                        @include('finances._statut', ['frais' => $f])
                    </li>
                @endforeach
            </ul>
        </section>
        <section class="bg-white rounded-xl border border-gray-200 shadow-sm">
            <h3 class="px-5 py-4 text-base font-bold text-gray-900 border-b border-gray-200">Versements</h3>
            <ul class="divide-y divide-gray-100 text-sm text-gray-800">
                @forelse($situation['paiements'] as $p)
                    <li class="px-5 py-3 flex flex-wrap items-center gap-x-4 gap-y-1">
                        <span class="flex-1">{{ $p->date_paiement->format('d/m/Y') }}, {{ $p->mode_libelle }}<span class="block text-xs text-gray-600">{{ $p->numero }}{{ $p->estAnnule() ? ', annulé' : '' }}</span></span>
                        <span class="font-semibold tabular-nums {{ $p->estAnnule() ? 'line-through text-gray-500' : '' }}">{{ $ecole->montant($p->montant) }}</span>
                        <a href="{{ $recu($p) }}" target="_blank" class="text-blue-900 font-medium hover:underline">Reçu</a>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-gray-600">Aucun versement enregistré.</li>
                @endforelse
            </ul>
        </section>
    @endif
</div>
@endsection
