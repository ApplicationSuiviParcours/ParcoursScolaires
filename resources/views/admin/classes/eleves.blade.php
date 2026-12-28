@extends('layouts.app')

@php use App\Support\Ui; @endphp

@section('title', 'Élèves · ' . $classe->nom)
@section('sous-titre', $inscriptions->total() . ' élève(s) inscrit(s) · ' . $classe->capacite . ' places')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.classes.eleves-pdf', $classe)">PDF</x-ui.bouton>
    <x-ui.bouton genre="secondaire" :href="route('admin.classes.show', $classe)">La classe</x-ui.bouton>
@endsection

@section('content')
<x-ui.tableau :liste="$inscriptions">
    <x-slot:tete>
        <th class="{{ Ui::TH }}">Élève</th>
        <th class="{{ Ui::TH }} hidden sm:table-cell">Matricule</th>
        <th class="{{ Ui::TH }} hidden md:table-cell">Contact</th>
        <th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th>
    </x-slot:tete>
    @foreach($inscriptions as $inscription)
        @continue(! $inscription->eleve)
        <tr>
            <td class="{{ Ui::TD }} font-medium text-gray-900 dark:text-white">{{ $inscription->eleve->nom }} {{ $inscription->eleve->prenom }}</td>
            <td class="{{ Ui::TD }} hidden sm:table-cell"><span class="font-mono text-xs">{{ $inscription->eleve->matricule }}</span></td>
            <td class="{{ Ui::TD }} hidden md:table-cell">{{ $inscription->eleve->telephone ?: '—' }}</td>
            <td class="{{ Ui::TD }} text-right"><x-ui.action :href="route('admin.eleves.show', $inscription->eleve)" icone="voir" titre="Voir la fiche" /></td>
        </tr>
    @endforeach
    <x-slot:vide><x-ui.vide titre="Aucun élève inscrit dans cette classe" /></x-slot:vide>
</x-ui.tableau>
@endsection
