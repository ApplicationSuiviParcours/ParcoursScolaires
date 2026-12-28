@extends('layouts.app')

@php
    $nonRenseigne = '<span class="text-gray-400">Non renseigné</span>';
    $ligne = fn ($v) => filled($v) ? e($v) : $nonRenseigne;
    $affectations = $enseignant->enseignantMatiereClasses()->with(['classe:id,nom', 'matiere:id,nom'])->get();
@endphp

@section('title', 'Mon profil')
@section('sous-titre', 'Vos informations dans l\'établissement.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('profile.password')">Changer mon mot de passe</x-ui.bouton>
    <x-ui.bouton :href="route('profile.edit')">Modifier mon profil</x-ui.bouton>
@endsection

@section('content')
<div class="grid max-w-5xl grid-cols-1 gap-6 lg:grid-cols-3">
    <x-ui.carte class="lg:col-span-3">
        <div class="flex flex-col items-center gap-5 sm:flex-row">
            <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-primary-600 text-xl font-semibold text-white" aria-hidden="true">
                {{ mb_strtoupper(mb_substr($enseignant->prenom ?? 'E', 0, 1) . mb_substr($enseignant->nom ?? '', 0, 1)) }}
            </span>
            <div class="text-center sm:text-left">
                <p class="text-xl font-semibold text-gray-900 dark:text-white">{{ $enseignant->prenom }} {{ $enseignant->nom }}</p>
                <p class="text-sm text-gray-500">{{ $enseignant->specialite ?: 'Enseignant' }}@if($enseignant->matricule) · matricule {{ $enseignant->matricule }}@endif</p>
            </div>
            @if($enseignant->user)
                <div class="sm:ml-auto"><x-ui.badge :couleur="$enseignant->user->is_active ? 'vert' : 'rouge'">Compte {{ $enseignant->user->is_active ? 'actif' : 'inactif' }}</x-ui.badge></div>
            @endif
        </div>
    </x-ui.carte>

    <x-ui.carte titre="Coordonnées" class="lg:col-span-2">
        <dl class="grid grid-cols-1 gap-5 text-sm sm:grid-cols-2">
            <div><dt class="text-gray-500">E-mail de connexion</dt><dd class="mt-0.5 font-medium text-gray-900 dark:text-white">{!! $ligne($enseignant->user?->email ?? $enseignant->email) !!}</dd></div>
            <div><dt class="text-gray-500">Téléphone</dt><dd class="mt-0.5 font-medium text-gray-900 dark:text-white">{!! $ligne($enseignant->telephone) !!}</dd></div>
            <div><dt class="text-gray-500">Genre</dt><dd class="mt-0.5 font-medium text-gray-900 dark:text-white">{!! $ligne(['m' => 'Masculin', 'f' => 'Féminin', 'M' => 'Masculin', 'F' => 'Féminin'][$enseignant->genre] ?? null) !!}</dd></div>
            <div><dt class="text-gray-500">Date d'embauche</dt><dd class="mt-0.5 font-medium text-gray-900 dark:text-white">{!! $ligne($enseignant->date_embauche ? \Illuminate\Support\Carbon::parse($enseignant->date_embauche)->format('d/m/Y') : null) !!}</dd></div>
            <div class="sm:col-span-2"><dt class="text-gray-500">Adresse</dt><dd class="mt-0.5 font-medium text-gray-900 dark:text-white">{!! $ligne($enseignant->adresse) !!}</dd></div>
        </dl>
        <p class="mt-5 text-xs text-gray-500">Une information est fausse ? Demandez à l'administration de l'établissement de la corriger.</p>
    </x-ui.carte>

    <x-ui.carte titre="Mes classes" :lien="route('enseignant.classes')" lien-texte="Voir" serre>
        @if($affectations->isEmpty())
            <x-ui.vide titre="Aucune classe" texte="L'administration doit vous affecter." />
        @else
            <ul class="{{ \App\Support\Ui::LIGNES }}">
                @foreach($affectations->groupBy('classe_id') as $groupe)
                    <li class="px-5 py-3">
                        <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $groupe->first()->classe?->nom }}</p>
                        <p class="text-xs text-gray-500">{{ $groupe->pluck('matiere.nom')->filter()->implode(', ') }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.carte>
</div>
@endsection
