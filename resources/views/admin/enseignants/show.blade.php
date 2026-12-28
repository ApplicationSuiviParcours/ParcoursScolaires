@extends('layouts.app')

@php
    use App\Support\Ui;
    $e = $enseignant;
    $parClasse = $e->enseignantMatiereClasses->groupBy('classe_id');
@endphp

@section('title', $e->prenom . ' ' . $e->nom)
@section('sous-titre', collect([$e->specialite ?: 'Enseignant', 'matricule ' . $e->matricule])->implode(' · '))
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.enseignants.index')">Tous les enseignants</x-ui.bouton>
    <x-ui.bouton genre="secondaire" :href="route('admin.enseignant_matiere_classes.create', ['enseignant_id' => $e->id])">Affecter une classe</x-ui.bouton>
    <x-ui.bouton :href="route('admin.enseignants.edit', $e)">Modifier</x-ui.bouton>
@endsection

@section('content')
@if($e->user?->must_change_password)
    <x-ui.alerte type="attention" class="mb-6">{{ $e->prenom }} n'a pas encore remplacé son mot de passe provisoire.</x-ui.alerte>
@endif

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="space-y-6">
        <x-ui.carte>
            <div class="flex items-center gap-4">
                @if($e->photo)
                    <img src="{{ Storage::url($e->photo) }}" alt="" class="h-16 w-16 rounded-full object-cover">
                @else
                    <span class="flex h-16 w-16 items-center justify-center rounded-full bg-primary-600 text-lg font-semibold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($e->prenom, 0, 1) . mb_substr($e->nom, 0, 1)) }}</span>
                @endif
                <div>
                    <p class="font-semibold text-gray-900 dark:text-white">{{ $e->prenom }} {{ $e->nom }}</p>
                    <div class="mt-1 flex flex-wrap gap-1">@if($e->statut)<x-ui.badge couleur="vert">Actif</x-ui.badge>@else<x-ui.badge couleur="gris">Inactif</x-ui.badge>@endif</div>
                </div>
            </div>
            <dl class="mt-5 space-y-4 border-t border-gray-100 pt-5 dark:border-white/10">
                <x-ui.info libelle="E-mail de connexion" :valeur="$e->user?->email ?? $e->email" />
                <x-ui.info libelle="Téléphone" :valeur="$e->telephone" />
                <x-ui.info libelle="Genre" :valeur="['m' => 'Homme', 'f' => 'Femme'][$e->genre] ?? null" />
                <x-ui.info libelle="Naissance" :valeur="$e->date_naissance ? \Illuminate\Support\Carbon::parse($e->date_naissance)->format('d/m/Y') . ($e->lieu_naissance ? ' à ' . $e->lieu_naissance : '') : null" />
                <x-ui.info libelle="Adresse" :valeur="$e->adresse" />
                <x-ui.info libelle="Dernière connexion" :valeur="$e->user?->last_login_at ? \Illuminate\Support\Carbon::parse($e->user->last_login_at)->diffForHumans() : 'jamais'" />
            </dl>
        </x-ui.carte>

        @if($e->user)
            <x-ui.carte titre="Mot de passe" sous-titre="En cas d'oubli : un mot de passe provisoire est créé, à changer à la prochaine connexion.">
                <form method="POST" action="{{ route('admin.users.reset-password', $e->user) }}" onsubmit="return confirm('Créer un nouveau mot de passe provisoire pour {{ e(addslashes($e->prenom)) }} ?')">
                    @csrf <x-ui.bouton genre="secondaire" taille="petit" type="submit">Réinitialiser le mot de passe</x-ui.bouton>
                </form>
            </x-ui.carte>
        @endif
    </div>

    <div class="space-y-6 lg:col-span-2">
        <x-ui.tableau>
            <x-slot:outils>
                <h2 class="text-base font-semibold text-gray-900 dark:text-white">Classes et matières</h2>
                <span class="text-sm text-gray-500">{{ $parClasse->count() }} classe(s)</span>
            </x-slot:outils>
            <x-slot:tete><th class="{{ Ui::TH }}">Classe</th><th class="{{ Ui::TH }}">Matières</th><th class="{{ Ui::TH }} text-right"><span class="sr-only">Actions</span></th></x-slot:tete>
            @forelse($parClasse as $affectations)
                <tr>
                    <td class="{{ Ui::TD }} font-medium text-gray-900 dark:text-white">{{ $affectations->first()->classe?->nom ?? '—' }}</td>
                    <td class="{{ Ui::TD }}"><div class="flex flex-wrap gap-1">@foreach($affectations as $a)<x-ui.badge couleur="primaire">{{ $a->matiere?->nom }}</x-ui.badge>@endforeach</div></td>
                    <td class="{{ Ui::TD }} whitespace-nowrap text-right">
                        @foreach($affectations as $a)<x-ui.action :href="route('admin.enseignant_matiere_classes.edit', $a)" icone="modifier" :titre="'Modifier : ' . $a->matiere?->nom" />@endforeach
                    </td>
                </tr>
            @empty
                <tr><td colspan="3"><x-ui.vide titre="Aucune classe affectée" texte="Sans affectation, l'enseignant ne peut ni faire l'appel ni saisir de notes.">
                    <x-ui.bouton taille="petit" :href="route('admin.enseignant_matiere_classes.create', ['enseignant_id' => $e->id])">Affecter une classe</x-ui.bouton>
                </x-ui.vide></td></tr>
            @endforelse
        </x-ui.tableau>

        <x-ui.tableau>
            <x-slot:outils><h2 class="text-base font-semibold text-gray-900 dark:text-white">Dernières évaluations</h2></x-slot:outils>
            <x-slot:tete><th class="{{ Ui::TH }}">Évaluation</th><th class="{{ Ui::TH }}">Date</th></x-slot:tete>
            @forelse($e->evaluations as $evaluation)
                <tr>
                    <td class="{{ Ui::TD }} font-medium text-gray-900 dark:text-white">{{ $evaluation->nom }}</td>
                    <td class="{{ Ui::TD }} whitespace-nowrap">{{ $evaluation->date_evaluation?->format('d/m/Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="2"><x-ui.vide titre="Aucune évaluation" /></td></tr>
            @endforelse
        </x-ui.tableau>
    </div>
</div>
@endsection
