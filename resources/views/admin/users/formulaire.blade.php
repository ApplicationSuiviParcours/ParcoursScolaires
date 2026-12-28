@extends('layouts.app')

@php
    use App\Support\Ui;
    $modification = $user->exists;
    $libelles = [
        'administrateur' => ['Administrateur', 'Gère toute l\'école.'],
        'comptable' => ['Comptable', 'Frais, paiements et dépenses.'],
        'enseignant' => ['Enseignant', 'Espace enseignant : appel, notes, cours.'],
        'eleve' => ['Élève', 'Application mobile.'],
        'parent' => ['Parent', 'Application mobile.'],
    ];
    $choisis = array_map('intval', old('roles', $userRoles));
    $nomsRoles = $roles->pluck('name', 'id');
    $dernierAdmin = $dernierAdmin ?? false;
    $retour = $modification ? route('admin.users.show', $user) : route('admin.users.index');
@endphp

@section('title', $modification ? 'Modifier l\'utilisateur' : 'Nouvel utilisateur')
@section('sous-titre', $modification ? $user->name . ' · ' . $user->email : 'Un mot de passe provisoire est créé ; la personne devra le changer à sa première connexion.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="$retour">Retour</x-ui.bouton>
@endsection

@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $modification ? route('admin.users.update', $user) : route('admin.users.store') }}" class="space-y-8"
      x-data="{ roles: @js(array_map('strval', $choisis)), noms: @js($nomsRoles), apercu: null,
               a(nom) { return this.roles.some(id => this.noms[id] === nom) },
               get profil() { return ['eleve', 'enseignant', 'parent'].some(r => this.a(r)) } }">
    @csrf
    @if($modification) @method('PUT') @endif

    @if($errors->any())
        <x-ui.alerte type="erreur">{{ $errors->first('roles') ?: 'Le formulaire contient ' . $errors->count() . ' erreur(s) : elles sont indiquées sous les champs concernés.' }}</x-ui.alerte>
    @endif
    @if($dernierAdmin)
        <x-ui.alerte type="attention">C'est le dernier administrateur actif de l'école : il garde son rôle et reste actif.</x-ui.alerte>
    @endif

    <x-ui.section titre="Identité" description="Le nom tel qu'il s'affiche dans l'application ; l'e-mail sert à se connecter.">
        <x-ui.champ label="Nom complet" nom="name" requis aide="Prénom puis nom."><input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" class="{{ Ui::CHAMP }}"></x-ui.champ>
        <x-ui.champ label="E-mail" nom="email" requis><input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="off" class="{{ Ui::CHAMP }}"></x-ui.champ>
    </x-ui.section>

    <x-ui.section titre="Rôles" description="Ce que la personne peut faire. Pour un élève, un parent ou un enseignant, une fiche est créée en même temps." :colonnes="1">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            @foreach($roles as $r)
                @php $bloque = $dernierAdmin && $r->name === 'administrateur'; @endphp
                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-300 p-3 text-sm has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50 dark:border-white/15 dark:has-[:checked]:bg-primary-500/10 {{ $bloque ? 'opacity-70' : '' }}">
                    <input type="checkbox" name="roles[]" value="{{ $r->id }}" x-model="roles" @checked(in_array($r->id, $choisis)) @if($bloque) onclick="return false" @endif class="mt-0.5 h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                    <span><span class="block font-medium text-gray-900 dark:text-white">{{ $libelles[$r->name][0] ?? ucfirst($r->name) }}</span><span class="text-gray-500">{{ $libelles[$r->name][1] ?? '' }}</span></span>
                </label>
            @endforeach
        </div>
    </x-ui.section>

    @unless($modification)
        <template x-if="profil">
            <x-ui.section titre="Fiche" description="Ces informations remplissent la fiche créée pour l'élève, le parent ou l'enseignant. La date de naissance est demandée pour un élève ou un enseignant.">
                <x-ui.champ label="Genre" nom="genre" requis>
                    <select id="genre" name="genre" required class="{{ Ui::CHAMP }}"><option value="">—</option><option value="m" @selected(old('genre') === 'm')>Masculin</option><option value="f" @selected(old('genre') === 'f')>Féminin</option></select>
                </x-ui.champ>
                <x-ui.champ label="Téléphone" nom="telephone"><input id="telephone" type="tel" name="telephone" value="{{ old('telephone') }}" pattern="[0-9\s\+\-]{6,20}" class="{{ Ui::CHAMP }}"></x-ui.champ>
                <x-ui.champ label="Date de naissance" nom="date_naissance"><input id="date_naissance" type="date" name="date_naissance" value="{{ old('date_naissance') }}" max="{{ now()->subDay()->toDateString() }}" x-bind:required="a('eleve') || a('enseignant')" class="{{ Ui::CHAMP }}"></x-ui.champ>
                <x-ui.champ label="Lieu de naissance" nom="lieu_naissance"><input id="lieu_naissance" name="lieu_naissance" value="{{ old('lieu_naissance') }}" maxlength="255" class="{{ Ui::CHAMP }}"></x-ui.champ>
                <x-ui.champ label="Adresse" nom="adresse" class="sm:col-span-full"><input id="adresse" name="adresse" value="{{ old('adresse') }}" maxlength="500" class="{{ Ui::CHAMP }}"></x-ui.champ>
                <template x-if="a('enseignant')"><x-ui.champ label="Spécialité" nom="specialite"><input id="specialite" name="specialite" value="{{ old('specialite') }}" maxlength="255" class="{{ Ui::CHAMP }}"></x-ui.champ></template>
                <template x-if="a('parent')"><x-ui.champ label="Profession" nom="profession"><input id="profession" name="profession" value="{{ old('profession') }}" maxlength="255" class="{{ Ui::CHAMP }}"></x-ui.champ></template>
            </x-ui.section>
        </template>
    @endunless

    <x-ui.section titre="Photo" description="JPEG, PNG ou GIF, 2 Mo au plus." :colonnes="1">
        <div class="flex items-center gap-5">
            <span class="h-20 w-20 shrink-0 overflow-hidden rounded-full bg-gray-100 dark:bg-white/5">
                <template x-if="apercu"><img :src="apercu" alt="" class="h-full w-full object-cover"></template>
                <img x-show="! apercu" src="{{ $user->photo_url }}" alt="" class="h-full w-full object-cover">
            </span>
            <div class="flex-1 space-y-3">
                <x-ui.champ :label="$user->photo ? 'Remplacer la photo' : 'Choisir une photo'" nom="photo">
                    <input id="photo" type="file" name="photo" accept="image/*" @change="const f = $event.target.files[0]; apercu = f ? URL.createObjectURL(f) : null"
                           class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-full file:border-0 file:bg-primary-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-primary-700 hover:file:bg-primary-100 dark:text-gray-400 dark:file:bg-primary-500/10 dark:file:text-primary-300">
                </x-ui.champ>
                @if($modification && $user->photo)
                    <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400"><input type="checkbox" name="remove_photo" value="1" class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500"> Retirer la photo actuelle</label>
                @endif
            </div>
        </div>
    </x-ui.section>

    <x-ui.section titre="Compte" :colonnes="1">
        @if($dernierAdmin || ($modification && $user->is(auth()->user())))
            <input type="hidden" name="is_active" value="1">
            <x-ui.info libelle="Statut" valeur="Actif — vous ne pouvez pas désactiver ce compte." />
        @else
            <x-ui.interrupteur nom="is_active" :valeur="(bool) old('is_active', $user->is_active ?? true)" label="Compte actif" aide="Un compte inactif ne peut plus se connecter." />
        @endif
        <x-ui.interrupteur nom="email_verified" :valeur="(bool) old('email_verified', (bool) $user->email_verified_at)" label="E-mail vérifié" />
    </x-ui.section>

    <x-ui.pied-formulaire :annuler="$retour">{{ $modification ? 'Enregistrer les modifications' : 'Créer l\'utilisateur' }}</x-ui.pied-formulaire>
</form>
@endsection
