@extends('layouts.app')

@php
    use App\Support\Ui;
    $champ = Ui::CHAMP;
    $e = $etablissement;
@endphp

@section('title', $e->nom)
@section('sous-titre', collect([$e->type_libelle, $e->ville, 'préfixe ' . $e->prefixe_matricule])->filter()->implode(' · '))
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('plateforme.etablissements.index')">Tous les établissements</x-ui.bouton>
    <form method="POST" action="{{ route('plateforme.etablissements.basculer', $e) }}" @if($e->actif) onsubmit="return confirm('Désactiver cet établissement ? Tous ses utilisateurs perdront l\'accès immédiatement. Les données sont conservées.')" @endif>
        @csrf @method('PATCH')
        <x-ui.bouton :genre="$e->actif ? 'danger' : 'secondaire'" type="submit">{{ $e->actif ? 'Désactiver' : 'Réactiver' }}</x-ui.bouton>
    </form>
    <x-ui.bouton icone="crayon" :href="route('plateforme.etablissements.edit', $e)">Modifier</x-ui.bouton>
@endsection

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.stat libelle="Élèves" :valeur="$e->eleves_count" />
        <x-ui.stat libelle="Enseignants" :valeur="$e->enseignants_count" />
        <x-ui.stat libelle="Parents" :valeur="$e->parents_count" />
        <x-ui.stat libelle="Classes" :valeur="$e->classes_count" />
    </div>

    <x-ui.carte>
        <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <x-ui.info libelle="Sigle" :valeur="$e->sigle" />
            <x-ui.info libelle="Téléphone" :valeur="$e->telephone" />
            <x-ui.info libelle="E-mail" :valeur="$e->email" class="break-words" />
            <x-ui.info libelle="Numéro d'autorisation" :valeur="$e->numero_autorisation" />
            <x-ui.info libelle="Adresse" :valeur="$e->adresse" class="sm:col-span-2" />
            <x-ui.info libelle="État" class="sm:col-span-2">@include('plateforme.etat', ['actif' => $e->actif])</x-ui.info>
        </dl>
    </x-ui.carte>

    @include('plateforme._abonnement')

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
        <x-ui.carte titre="Comptes de gestion" sous-titre="Administrateurs et comptables de l'école." serre class="lg:col-span-2">
            <ul class="{{ Ui::LIGNES }}">
                @forelse($comptes as $compte)
                    <li class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <p class="font-medium text-gray-900 dark:text-white">{{ $compte->name }} <span class="font-normal text-gray-500">· {{ $compte->getRoleLibelle() }}</span>@unless($compte->is_active) <x-ui.badge couleur="rouge">Désactivé</x-ui.badge>@endunless</p>
                            <p class="break-all text-sm text-gray-500">{{ $compte->email }}</p>
                            <p class="text-xs text-gray-500">{{ $compte->last_login_at ? 'Dernière connexion le ' . \Carbon\Carbon::parse($compte->last_login_at)->format('d/m/Y à H:i') : 'Jamais connecté' }}</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('plateforme.comptes.mot-de-passe', [$e, $compte]) }}" onsubmit="return confirm('Créer un nouveau mot de passe ? L\'ancien ne fonctionnera plus.')">
                                @csrf <x-ui.bouton genre="secondaire" taille="petit" type="submit">Nouveau mot de passe</x-ui.bouton>
                            </form>
                            <form method="POST" action="{{ route('plateforme.comptes.basculer', [$e, $compte]) }}">
                                @csrf @method('PATCH') <x-ui.bouton genre="discret" taille="petit" type="submit">{{ $compte->is_active ? 'Désactiver' : 'Réactiver' }}</x-ui.bouton>
                            </form>
                        </div>
                    </li>
                @empty
                    <li class="px-5 py-8 text-sm text-gray-500">Aucun compte : personne ne peut encore gérer cet établissement.</li>
                @endforelse
            </ul>
        </x-ui.carte>

        <x-ui.carte titre="Ajouter un compte" sous-titre="Un mot de passe provisoire s'affichera une seule fois, à transmettre à la personne.">
            <form method="POST" action="{{ route('plateforme.comptes.store', $e) }}" class="space-y-4">
                @csrf
                <div><label for="name" class="{{ Ui::ETIQUETTE }}">Nom complet</label><input id="name" name="name" value="{{ old('name') }}" required class="{{ $champ }}">@error('name', 'compte')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror</div>
                <div><label for="email" class="{{ Ui::ETIQUETTE }}">E-mail de connexion</label><input id="email" name="email" type="email" value="{{ old('email') }}" required class="{{ $champ }}">@error('email', 'compte')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror</div>
                <div><label for="role" class="{{ Ui::ETIQUETTE }}">Rôle</label>
                    <select id="role" name="role" class="{{ $champ }}"><option value="administrateur" @selected(old('role') !== 'comptable')>Administrateur</option><option value="comptable" @selected(old('role') === 'comptable')>Comptable</option></select>
                    @error('role', 'compte')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                </div>
                <x-ui.bouton type="submit" class="w-full justify-center">Créer le compte</x-ui.bouton>
            </form>
        </x-ui.carte>
    </div>

    @if($e->supprimable())
        <form method="POST" action="{{ route('plateforme.etablissements.destroy', $e) }}" onsubmit="return confirm('Supprimer définitivement cet établissement et ses comptes ?')" class="flex justify-end">
            @csrf @method('DELETE') <x-ui.bouton genre="discret" taille="petit" type="submit" class="!text-red-600">Supprimer cet établissement vide</x-ui.bouton>
        </form>
    @endif
</div>
@endsection
