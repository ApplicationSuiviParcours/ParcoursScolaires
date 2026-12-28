@extends('layouts.app')

@php
    $r = $reinscription; $e = $r->eleve;
    $couleurs = ['en_attente' => 'orange', 'confirmee' => 'vert', 'annulee' => 'gris'];
@endphp

@section('title', 'Réinscription de ' . ($e ? $e->prenom . ' ' . $e->nom : 'l\'élève'))
@section('sous-titre', collect([$r->classe?->nom, $r->anneeScolaire?->nom])->filter()->implode(' · '))
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.reinscriptions.index')">Toutes les réinscriptions</x-ui.bouton>
    <x-ui.bouton :href="route('admin.reinscriptions.edit', $r)">Modifier</x-ui.bouton>
@endsection

@section('content')
@if($r->statut === 'confirmee' && $r->anneeScolaire && ! $r->anneeScolaire->active)
    <x-ui.alerte type="info" class="mb-6">L'élève rejoindra {{ $r->classe?->nom }} à l'activation de l'année {{ $r->anneeScolaire->nom }}.</x-ui.alerte>
@endif

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <x-ui.carte titre="Réinscription" class="lg:col-span-2">
        <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-ui.info libelle="Statut"><x-ui.badge :couleur="$couleurs[$r->statut] ?? 'gris'">{{ \App\Models\Reinscription::STATUTS[$r->statut] ?? $r->statut }}</x-ui.badge></x-ui.info>
            <x-ui.info libelle="Date" :valeur="$r->date_reinscription?->format('d/m/Y')" />
            <x-ui.info libelle="Classe">@if($r->classe)<a href="{{ route('admin.classes.show', $r->classe) }}" class="text-primary-700 hover:underline dark:text-primary-300">{{ $r->classe->nom }}</a>@endif</x-ui.info>
            <x-ui.info libelle="Année scolaire" :valeur="$r->anneeScolaire?->nom" />
            <x-ui.info libelle="Décision de l'année précédente" :valeur="$decision ? $decision->decision_libelle . ' (' . $decision->classe?->nom . ')' : null" />
            <x-ui.info libelle="Redoublant" :valeur="$r->est_redoublant ? 'Oui' : 'Non'" />
            <x-ui.info libelle="Observation" :valeur="$r->observation" class="sm:col-span-2" />
        </dl>
        <div class="mt-6 border-t border-gray-100 pt-5 dark:border-white/10">
            <form method="POST" action="{{ route('admin.reinscriptions.destroy', $r) }}" onsubmit="return confirm('Supprimer cette réinscription ?')">
                @csrf @method('DELETE')
                <x-ui.bouton genre="danger" taille="petit" type="submit">Supprimer</x-ui.bouton>
            </form>
        </div>
    </x-ui.carte>

    <x-ui.carte titre="Élève">
        @if($e)
            <a href="{{ route('admin.eleves.show', $e) }}" class="flex items-center gap-3 rounded-lg p-1 hover:bg-gray-50 dark:hover:bg-white/5">
                @if($e->photo)<img src="{{ Storage::url($e->photo) }}" alt="" class="h-12 w-12 rounded-full object-cover">
                @else<span class="flex h-12 w-12 items-center justify-center rounded-full bg-primary-600 font-semibold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($e->prenom, 0, 1) . mb_substr($e->nom, 0, 1)) }}</span>@endif
                <span><span class="block font-medium text-gray-900 dark:text-white">{{ $e->prenom }} {{ $e->nom }}</span><span class="text-sm text-gray-500">{{ $e->matricule }}</span></span>
            </a>
        @else
            <p class="text-sm text-gray-500">L'élève a été supprimé.</p>
        @endif
    </x-ui.carte>
</div>
@endsection
