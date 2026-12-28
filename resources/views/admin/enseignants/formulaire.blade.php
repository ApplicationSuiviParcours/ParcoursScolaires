@extends('layouts.app')

@php
    use App\Support\Ui;
    $modification = $enseignant->exists;
    $valeur = fn (string $champ) => old($champ, $enseignant->{$champ});
@endphp

@section('title', $modification ? 'Modifier l\'enseignant' : 'Nouvel enseignant')
@section('sous-titre', $modification ? $enseignant->prenom . ' ' . $enseignant->nom . ' · ' . $enseignant->matricule : 'Son compte de connexion est créé en même temps ; vous lui affecterez ensuite ses classes et matières.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="$modification ? route('admin.enseignants.show', $enseignant) : route('admin.enseignants.index')">Retour</x-ui.bouton>
@endsection

@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $modification ? route('admin.enseignants.update', $enseignant) : route('admin.enseignants.store') }}" class="space-y-8" x-data="{ apercu: null }">
    @csrf
    @if($modification) @method('PUT') @endif

    @if($errors->any())
        <x-ui.alerte type="erreur">Le formulaire contient {{ $errors->count() }} erreur(s) : elles sont indiquées sous les champs concernés.</x-ui.alerte>
    @endif

    <x-ui.section titre="Identité" description="Le matricule est attribué automatiquement.">
        <x-ui.champ label="Nom" nom="nom" requis><input id="nom" name="nom" value="{{ $valeur('nom') }}" required maxlength="255" class="{{ Ui::CHAMP }}"></x-ui.champ>
        <x-ui.champ label="Prénom(s)" nom="prenom" requis><input id="prenom" name="prenom" value="{{ $valeur('prenom') }}" required maxlength="255" class="{{ Ui::CHAMP }}"></x-ui.champ>
        <x-ui.champ label="Date de naissance" nom="date_naissance" requis>
            <input id="date_naissance" type="date" name="date_naissance" value="{{ old('date_naissance', $enseignant->date_naissance ? \Illuminate\Support\Carbon::parse($enseignant->date_naissance)->toDateString() : '') }}" required max="{{ today()->toDateString() }}" class="{{ Ui::CHAMP }}">
        </x-ui.champ>
        <x-ui.champ label="Lieu de naissance" nom="lieu_naissance" requis><input id="lieu_naissance" name="lieu_naissance" value="{{ $valeur('lieu_naissance') }}" required maxlength="255" class="{{ Ui::CHAMP }}"></x-ui.champ>
        <x-ui.champ label="Genre" nom="genre" requis>
            <div class="flex gap-2">
                @foreach(['m' => 'Homme', 'f' => 'Femme'] as $code => $libelle)
                    <label class="flex flex-1 cursor-pointer items-center gap-2 rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-700 has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50 has-[:checked]:text-primary-700 dark:border-white/15 dark:text-gray-300 dark:has-[:checked]:bg-primary-500/10 dark:has-[:checked]:text-primary-300">
                        <input type="radio" name="genre" value="{{ $code }}" required @checked($valeur('genre') === $code) class="h-4 w-4 border-gray-300 text-primary-600 focus:ring-primary-500"> {{ $libelle }}
                    </label>
                @endforeach
            </div>
        </x-ui.champ>
        <x-ui.champ label="Spécialité" nom="specialite" aide="La matière principale, par exemple « Mathématiques ».">
            <input id="specialite" name="specialite" value="{{ $valeur('specialite') }}" maxlength="255" class="{{ Ui::CHAMP }}">
        </x-ui.champ>
    </x-ui.section>

    <x-ui.section titre="Coordonnées" description="L'e-mail sert à se connecter à l'espace enseignant ; le compte suit la fiche.">
        <x-ui.champ label="E-mail" nom="email" requis><input id="email" type="email" name="email" value="{{ $valeur('email') }}" required maxlength="255" autocomplete="off" class="{{ Ui::CHAMP }}"></x-ui.champ>
        <x-ui.champ label="Téléphone" nom="telephone" aide="Chiffres, espaces, + et - seulement."><input id="telephone" type="tel" name="telephone" value="{{ $valeur('telephone') }}" pattern="[0-9\s\+\-]{6,20}" class="{{ Ui::CHAMP }}"></x-ui.champ>
        <x-ui.champ label="Adresse" nom="adresse" requis class="sm:col-span-full"><textarea id="adresse" name="adresse" rows="2" required class="{{ Ui::CHAMP }}">{{ $valeur('adresse') }}</textarea></x-ui.champ>
    </x-ui.section>

    <x-ui.section titre="Photo" description="JPEG, PNG ou GIF, 2 Mo au plus." :colonnes="1">
        <div class="flex items-center gap-5">
            <span class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-full bg-gray-100 text-gray-400 dark:bg-white/5">
                <template x-if="apercu"><img :src="apercu" alt="" class="h-full w-full object-cover"></template>
                @if($enseignant->photo)<img x-show="!apercu" src="{{ Storage::url($enseignant->photo) }}" alt="" class="h-full w-full object-cover">
                @else<svg x-show="!apercu" class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.1a7.5 7.5 0 0115 0"/></svg>@endif
            </span>
            <x-ui.champ :label="$enseignant->photo ? 'Remplacer la photo' : 'Choisir une photo'" nom="photo" class="flex-1">
                <input id="photo" type="file" name="photo" accept="image/*" @change="const f = $event.target.files[0]; apercu = f ? URL.createObjectURL(f) : null"
                       class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-full file:border-0 file:bg-primary-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-primary-700 hover:file:bg-primary-100 dark:text-gray-400 dark:file:bg-primary-500/10 dark:file:text-primary-300">
            </x-ui.champ>
        </div>
    </x-ui.section>

    <x-ui.section titre="Compte" :description="$modification ? 'Un enseignant inactif ne peut plus se connecter.' : 'Un mot de passe provisoire est généré et envoyé par e-mail ; il devra le changer à la première connexion.'" :colonnes="1">
        @if($modification)
            @if($enseignant->user_id)
                <input type="hidden" name="user_id" value="{{ $enseignant->user_id }}">
            @else
                <x-ui.champ label="Compte de connexion" nom="user_id" requis>
                    <select id="user_id" name="user_id" required class="{{ Ui::CHAMP }}">
                        <option value="">Choisir…</option>
                        @foreach($users as $u)<option value="{{ $u->id }}" @selected(old('user_id') == $u->id)>{{ $u->name }} · {{ $u->email }}</option>@endforeach
                    </select>
                </x-ui.champ>
            @endif
        @endif
        <x-ui.interrupteur nom="statut" :valeur="$modification ? (bool) $enseignant->statut : true" label="Enseignant actif" aide="Il apparaît dans les affectations et l'emploi du temps." />
    </x-ui.section>

    <x-ui.pied-formulaire :annuler="$modification ? route('admin.enseignants.show', $enseignant) : route('admin.enseignants.index')">
        {{ $modification ? 'Enregistrer les modifications' : 'Créer l\'enseignant' }}
    </x-ui.pied-formulaire>
</form>
@endsection
