@extends('layouts.app')

@php
    use App\Support\Ui;
    $ecole = \App\Models\Etablissement::courant();
@endphp

@section('title', 'Retards de paiement')
@section('sous-titre', $eleves->total() . ' élève(s) en retard pour ' . $annee->nom . ' · ' . $ecole->montant($total) . ' au total.')
@section('actions')
    <x-ui.bouton genre="secondaire" icone="export" :href="route('finances.retards.exporter', request()->only('annee', 'classe'))">Excel</x-ui.bouton>
@endsection

@section('content')
<div class="space-y-4">
    @include('finances._onglets')

    @error('eleves')<x-ui.alerte type="erreur">{{ $message }}</x-ui.alerte>@enderror

    <form method="GET" class="flex justify-end">
        <input type="hidden" name="annee" value="{{ $annee->id }}">
        <div class="w-56">
            <label for="classe" class="sr-only">Classe</label>
            <select id="classe" name="classe" onchange="this.form.submit()" class="{{ Ui::CHAMP }}"><option value="">Toutes les classes</option>@foreach($classes as $c)<option value="{{ $c->id }}" @selected(request()->integer('classe') === $c->id)>{{ $c->nom }}</option>@endforeach</select>
        </div>
    </form>

    <form method="POST" action="{{ route('finances.retards.relancer', ['annee' => $annee->id]) }}" x-data>
        @csrf
        <x-ui.tableau :liste="$eleves">
            <x-slot:tete>
                <th class="{{ Ui::TH }} w-10"><input type="checkbox" checked aria-label="Tout cocher" @change="$root.querySelectorAll('input[name=\'eleves[]\']').forEach(c => c.checked = $event.target.checked)" class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500"></th>
                <th class="{{ Ui::TH }}">Élève</th>
                <th class="{{ Ui::TH }} hidden md:table-cell">Classe</th>
                <th class="{{ Ui::TH }} text-right">En retard</th>
                <th class="{{ Ui::TH }} hidden text-right sm:table-cell">Depuis</th>
                <th class="{{ Ui::TH }} hidden lg:table-cell">Parents</th>
            </x-slot:tete>
            @foreach($eleves as $e)
                <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                    <td class="{{ Ui::TD }}"><input type="checkbox" name="eleves[]" value="{{ $e->id }}" checked aria-label="Relancer {{ $e->nom_complet }}" class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500"></td>
                    <td class="{{ Ui::TD }}">
                        <a href="{{ route('finances.eleves.show', ['eleve' => $e, 'annee' => $annee->id]) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $e->nom_complet }}</a>
                        <p class="text-xs text-gray-500">{{ $e->matricule }}</p>
                    </td>
                    <td class="{{ Ui::TD }} hidden md:table-cell">{{ $e->inscriptions->first(fn ($i) => $i->estActive())?->classe?->nom ?? 'Parti' }}</td>
                    <td class="{{ Ui::TD }} whitespace-nowrap text-right font-medium tabular-nums text-red-600 dark:text-red-400">{{ $ecole->montant($e->retard) }}</td>
                    <td class="{{ Ui::TD }} hidden whitespace-nowrap text-right tabular-nums sm:table-cell">{{ (int) \Illuminate\Support\Carbon::parse($e->retard_depuis)->diffInDays(today()) }} j</td>
                    <td class="{{ Ui::TD }} hidden text-xs lg:table-cell">@forelse($e->parents as $p)<p>{{ $p->prenom }} {{ $p->nom }}@if($p->telephone)<span class="text-gray-500"> · {{ $p->telephone }}</span>@endif</p>@empty<span class="text-gray-400">Aucun parent relié</span>@endforelse</td>
                </tr>
            @endforeach
            <x-slot:vide><x-ui.vide titre="Aucun retard" texte="Tous les élèves sont à jour de leurs paiements." /></x-slot:vide>
        </x-ui.tableau>
        @if($eleves->isNotEmpty())
            <div class="mt-4 flex justify-end"><x-ui.bouton type="submit" onclick="return confirm('Envoyer une relance aux parents des élèves cochés ?')">Relancer les parents cochés</x-ui.bouton></div>
        @endif
    </form>
</div>
@endsection
