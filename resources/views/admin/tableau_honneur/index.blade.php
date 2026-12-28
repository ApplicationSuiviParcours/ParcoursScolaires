@extends('layouts.app')

@php
    use App\Support\Ui;
    $ecole = \App\Models\Etablissement::courant();
    $max = (float) ($ecole->note_max ?: 20);
    $nombre = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',');
    $note = fn ($sur20) => $nombre($sur20 * $max / 20) . ' / ' . $nombre($max);
    $medailles = [1 => 'bg-amber-100 text-amber-800 ring-amber-300 dark:bg-amber-500/15 dark:text-amber-300', 2 => 'bg-gray-100 text-gray-700 ring-gray-300 dark:bg-white/10 dark:text-gray-200', 3 => 'bg-orange-100 text-orange-800 ring-orange-300 dark:bg-orange-500/15 dark:text-orange-300'];
@endphp

@section('title', 'Tableau d\'honneur')
@section('sous-titre', 'Les élèves d\'une classe classés par moyenne, d\'après leurs bulletins de la période.')
@section('actions')
    @if($classeId && $tableau->isNotEmpty())
        <x-ui.bouton icone="imprimer" :href="route('admin.tableau_honneur.print', request()->query() + ['annee_scolaire_id' => $anneeScolaireId])" target="_blank">Imprimer</x-ui.bouton>
    @endif
@endsection

@section('content')
<form method="GET" action="{{ route('admin.tableau_honneur.index') }}" class="{{ Ui::CARTE }} mb-6 grid grid-cols-1 gap-4 p-4 sm:grid-cols-2 lg:grid-cols-4">
    <x-ui.champ label="Année scolaire" nom="annee_scolaire_id">
        <select id="annee_scolaire_id" name="annee_scolaire_id" onchange="this.form.classe_id.value=''; this.form.submit()" class="{{ Ui::CHAMP }}">
            @foreach($anneeScolaires as $annee)<option value="{{ $annee->id }}" @selected($anneeScolaireId == $annee->id)>{{ $annee->nom }}</option>@endforeach
        </select>
    </x-ui.champ>
    <x-ui.champ label="Classe" nom="classe_id">
        <select id="classe_id" name="classe_id" onchange="this.form.submit()" class="{{ Ui::CHAMP }}">
            <option value="">Choisir…</option>
            @foreach($classes as $classe)<option value="{{ $classe->id }}" @selected($classeId == $classe->id)>{{ $classe->nom_complet ?? $classe->nom }}</option>@endforeach
        </select>
    </x-ui.champ>
    <x-ui.champ label="Période" nom="periode">
        <select id="periode" name="periode" onchange="this.form.submit()" class="{{ Ui::CHAMP }}">
            @foreach($ecole->periodes() as $p)<option value="{{ $p }}" @selected($periode === $p)>{{ $p }}</option>@endforeach
        </select>
    </x-ui.champ>
    <x-ui.champ label="Afficher" nom="top">
        <select id="top" name="top" onchange="this.form.submit()" class="{{ Ui::CHAMP }}">
            <option value="">Toute la classe</option>
            @foreach(collect([3, 5, 10])->push($top)->filter()->unique()->sort() as $n)<option value="{{ $n }}" @selected($top === $n)>Les {{ $n }} premiers</option>@endforeach
        </select>
    </x-ui.champ>
    <noscript><x-ui.bouton type="submit">Afficher</x-ui.bouton></noscript>
</form>

@if(! $classeId)
    <div class="{{ Ui::CARTE }}"><x-ui.vide titre="Choisissez une classe" texte="Le classement s'appuie sur les bulletins générés pour la période." /></div>
@else
    <x-ui.tableau>
        <x-slot:tete>
            <th class="{{ Ui::TH }} w-16">Rang</th>
            <th class="{{ Ui::TH }}">Élève</th>
            <th class="{{ Ui::TH }} text-right">Moyenne</th>
            <th class="{{ Ui::TH }} hidden sm:table-cell">Mention</th>
            <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
        </x-slot:tete>
        @foreach($tableau as $b)
            <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                <td class="{{ Ui::TD }}">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full text-sm font-semibold ring-1 ring-inset {{ $medailles[$b->rang] ?? 'text-gray-700 ring-transparent dark:text-gray-300' }}">{{ $b->rang ?? '—' }}</span>
                </td>
                <td class="{{ Ui::TD }}">
                    <a href="{{ route('admin.bulletins.show', $b) }}" class="font-medium text-gray-900 hover:text-primary-700 dark:text-white dark:hover:text-primary-300">{{ $b->eleve->nom }} {{ $b->eleve->prenom }}</a>
                    <span class="block text-xs text-gray-500">{{ $b->eleve->matricule }}</span>
                </td>
                <td class="{{ Ui::TD }} whitespace-nowrap text-right font-medium tabular-nums {{ $b->moyenne_generale < $ecole->seuil_sur20 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-white' }}">{{ $note($b->moyenne_generale) }}</td>
                <td class="{{ Ui::TD }} hidden sm:table-cell">@if($b->mention)<x-ui.badge couleur="primaire">{{ $b->mention }}</x-ui.badge>@else<span class="text-gray-400">—</span>@endif</td>
                <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                    <x-ui.action :href="route('admin.eleves.certificat', ['eleve' => $b->eleve->id, 'annee_scolaire_id' => $anneeScolaireId])" icone="imprimer" titre="Certificat" target="_blank" />
                </td>
            </tr>
        @endforeach
        <x-slot:vide><x-ui.vide titre="Aucun bulletin pour cette sélection" texte="Générez d'abord les bulletins de la classe pour cette période." /></x-slot:vide>
    </x-ui.tableau>
@endif
@endsection
