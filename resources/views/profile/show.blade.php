@extends('layouts.app')

@php
    use App\Support\Ui;
    use Illuminate\Support\Carbon;
    $provisoire = (bool) $user->must_change_password;
    $libellesRoles = ['super_admin' => 'Super administrateur', 'administrateur' => 'Administrateur', 'comptable' => 'Comptable', 'enseignant' => 'Enseignant', 'eleve' => 'Élève', 'parent' => 'Parent'];
    $suppression = $errors->getBag('userDeletion');
@endphp

@section('title', 'Mon compte')
@section('sous-titre', $provisoire ? 'Choisissez votre mot de passe pour continuer.' : $user->email)

@section('content')
<div class="space-y-8">
    @if($provisoire)
        <x-ui.alerte type="attention">Votre mot de passe est provisoire : choisissez-en un nouveau, que vous seul connaissez, pour accéder à l'application.</x-ui.alerte>
    @else
        <div class="{{ Ui::CARTE }} flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
            <img src="{{ $user->photo_url }}" alt="" class="h-14 w-14 rounded-full object-cover">
            <div class="min-w-0 flex-1">
                <p class="text-lg font-semibold text-gray-900 dark:text-white">{{ $user->name }}</p>
                <div class="mt-1 flex flex-wrap gap-1">
                    @foreach($user->roles as $r)<x-ui.badge couleur="primaire">{{ $libellesRoles[$r->name] ?? ucfirst($r->name) }}</x-ui.badge>@endforeach
                </div>
            </div>
            <dl class="grid grid-cols-2 gap-x-8 gap-y-2 text-sm">
                <x-ui.info libelle="Compte créé" :valeur="$user->created_at?->translatedFormat('d F Y')" />
                <x-ui.info libelle="Dernière connexion" :valeur="$user->last_login_at ? Carbon::parse($user->last_login_at)->diffForHumans() : null" />
            </dl>
        </div>

        <form method="POST" action="{{ route('profile.update') }}" id="informations" class="scroll-mt-24 space-y-6">
            @csrf @method('PATCH')
            <x-ui.section titre="Informations" description="Votre nom tel qu'il s'affiche, et l'e-mail qui sert à vous connecter.">
                <x-ui.champ label="Nom complet" nom="name" requis><input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name" class="{{ Ui::CHAMP }}"></x-ui.champ>
                <x-ui.champ label="E-mail" nom="email" requis :aide="$user->email_verified_at ? null : 'Adresse non vérifiée.'"><input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email" class="{{ Ui::CHAMP }}"></x-ui.champ>
            </x-ui.section>
            <x-ui.pied-formulaire>Enregistrer</x-ui.pied-formulaire>
        </form>
    @endif

    <form method="POST" action="{{ route('profile.password.update') }}" id="mot-de-passe" class="scroll-mt-24 space-y-6" x-data="{ voir: false, mdp: '' }">
        @csrf @method('PUT')
        <x-ui.section titre="Mot de passe" description="Au moins 8 caractères. Après le changement, l'application mobile vous demandera de vous reconnecter.">
            <x-ui.champ label="{{ $provisoire ? 'Mot de passe provisoire' : 'Mot de passe actuel' }}" nom="current_password" requis class="sm:col-span-full">
                <input id="current_password" name="current_password" x-bind:type="voir ? 'text' : 'password'" type="password" required autocomplete="current-password" class="{{ Ui::CHAMP }}">
            </x-ui.champ>
            <x-ui.champ label="Nouveau mot de passe" nom="new_password" requis>
                <input id="new_password" name="new_password" x-model="mdp" x-bind:type="voir ? 'text' : 'password'" type="password" required minlength="8" autocomplete="new-password" class="{{ Ui::CHAMP }}">
                <p class="mt-1 text-xs" :class="mdp.length >= 8 ? 'text-green-700 dark:text-green-400' : 'text-gray-500'" x-text="mdp.length >= 8 ? '8 caractères ou plus' : (8 - mdp.length) + ' caractère(s) de plus'"></p>
            </x-ui.champ>
            <x-ui.champ label="Confirmer" nom="new_password_confirmation" requis>
                <input id="new_password_confirmation" name="new_password_confirmation" x-bind:type="voir ? 'text' : 'password'" type="password" required autocomplete="new-password" class="{{ Ui::CHAMP }}">
            </x-ui.champ>
            <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400 sm:col-span-full"><input type="checkbox" x-model="voir" class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500"> Afficher les mots de passe</label>
        </x-ui.section>
        <x-ui.pied-formulaire>Changer le mot de passe</x-ui.pied-formulaire>
    </form>

    @if(! $provisoire && $enseignant)
        <x-ui.section titre="Dans l'établissement" description="Ces informations sont tenues par l'administration : demandez-lui de corriger une erreur." :colonnes="2">
            <x-ui.info libelle="Matricule" :valeur="$enseignant->matricule" />
            <x-ui.info libelle="Spécialité" :valeur="$enseignant->specialite" />
            <x-ui.info libelle="Téléphone" :valeur="$enseignant->telephone" />
            <x-ui.info libelle="Date d'embauche" :valeur="$enseignant->date_embauche ? Carbon::parse($enseignant->date_embauche)->format('d/m/Y') : null" />
            <x-ui.info libelle="Mes classes" class="sm:col-span-full">
                @forelse($enseignant->enseignantMatiereClasses->groupBy('classe_id') as $groupe)
                    <span class="block">{{ $groupe->first()->classe?->nom }} <span class="font-normal text-gray-500">· {{ $groupe->pluck('matiere.nom')->filter()->unique()->implode(', ') }}</span></span>
                @empty
                    <span class="font-normal text-gray-400">Aucune classe : l'administration doit vous affecter.</span>
                @endforelse
            </x-ui.info>
        </x-ui.section>
    @endif

    @if(! $provisoire)
        <x-ui.section titre="Supprimer mon compte" description="Définitif : vous ne pourrez plus vous connecter.">
            @if($dernierAdmin)
                <p class="text-sm text-gray-600 dark:text-gray-400 sm:col-span-full">Vous êtes le dernier administrateur actif de l'école : nommez d'abord un autre administrateur.</p>
            @else
                <form method="POST" action="{{ route('profile.destroy') }}" class="flex flex-col gap-3 sm:col-span-full sm:flex-row sm:items-end" onsubmit="return confirm('Supprimer définitivement votre compte ?')">
                    @csrf @method('DELETE')
                    <div class="flex-1">
                        <label for="password" class="{{ Ui::ETIQUETTE }}">Mot de passe, pour confirmer</label>
                        <input id="password" type="password" name="password" required autocomplete="current-password" class="{{ Ui::CHAMP }}">
                        @if($suppression->has('password'))<p class="mt-1 text-xs font-medium text-red-600 dark:text-red-400">{{ $suppression->first('password') }}</p>@endif
                    </div>
                    <x-ui.bouton genre="danger" type="submit">Supprimer mon compte</x-ui.bouton>
                </form>
            @endif
        </x-ui.section>
    @endif
</div>
@endsection
