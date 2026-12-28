{{-- Création et modification d'un élève : un seul formulaire, en sections --}}
@extends('layouts.app')

@php
    use App\Support\Ui;
    $modification = $eleve->exists;
    $valeur = fn (string $champ) => old($champ, $eleve->{$champ});
    $classesParAnnee = $classes->sortBy('nom')->groupBy(fn ($c) => $c->anneeScolaire?->nom ?? 'Sans année')->sortKeysDesc();
    $inscriptionActive = $modification ? $eleve->inscriptions()->actives()->with('classe')->orderByDesc('annee_scolaire_id')->first() : null;
    $champClasse = $modification ? 'nouvelle_classe_id' : 'classe_inscription_id';
@endphp

@section('title', $modification ? 'Modifier l\'élève' : 'Nouvel élève')
@section('sous-titre', $modification ? $eleve->nom . ' ' . $eleve->prenom . ' · ' . $eleve->matricule : 'Son compte de connexion pour l\'application mobile est créé en même temps.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="$modification ? route('admin.eleves.show', $eleve) : route('admin.eleves.index')">Retour</x-ui.bouton>
@endsection

@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $modification ? route('admin.eleves.update', $eleve) : route('admin.eleves.store') }}" class="space-y-8"
      x-data="{ apercu: null, motDePasse: @js((bool) old('update_user')) }">
    @csrf
    @if($modification)
        @method('PUT')
        <input type="hidden" name="matricule" value="{{ $eleve->matricule }}">
    @endif

    @if($errors->any())
        <x-ui.alerte type="erreur">Le formulaire contient {{ $errors->count() }} erreur(s) : elles sont indiquées sous les champs concernés.</x-ui.alerte>
    @endif

    <x-ui.section titre="Identité" description="Telle qu'elle figure sur l'acte de naissance. Le matricule est attribué automatiquement.">
        <x-ui.champ label="Nom" nom="nom" requis>
            <input id="nom" name="nom" value="{{ $valeur('nom') }}" required maxlength="255" autocomplete="off" class="{{ Ui::CHAMP }}">
        </x-ui.champ>
        <x-ui.champ label="Prénom(s)" nom="prenom" requis>
            <input id="prenom" name="prenom" value="{{ $valeur('prenom') }}" required maxlength="255" autocomplete="off" class="{{ Ui::CHAMP }}">
        </x-ui.champ>
        <x-ui.champ label="Date de naissance" nom="date_naissance" requis>
            <input id="date_naissance" type="date" name="date_naissance" value="{{ old('date_naissance', $eleve->date_naissance ? \Illuminate\Support\Carbon::parse($eleve->date_naissance)->toDateString() : '') }}" required max="{{ today()->toDateString() }}" class="{{ Ui::CHAMP }}">
        </x-ui.champ>
        <x-ui.champ label="Lieu de naissance" nom="lieu_naissance" requis>
            <input id="lieu_naissance" name="lieu_naissance" value="{{ $valeur('lieu_naissance') }}" required maxlength="255" class="{{ Ui::CHAMP }}">
        </x-ui.champ>
        <x-ui.champ label="Genre" nom="genre" requis>
            <div class="flex gap-2">
                @foreach(['m' => 'Garçon', 'f' => 'Fille'] as $code => $libelle)
                    <label class="flex flex-1 cursor-pointer items-center gap-2 rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-700 has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50 has-[:checked]:text-primary-700 dark:border-white/15 dark:text-gray-300 dark:has-[:checked]:bg-primary-500/10 dark:has-[:checked]:text-primary-300">
                        <input type="radio" name="genre" value="{{ $code }}" required @checked($valeur('genre') === $code) class="h-4 w-4 border-gray-300 text-primary-600 focus:ring-primary-500">
                        {{ $libelle }}
                    </label>
                @endforeach
            </div>
        </x-ui.champ>
        <x-ui.champ label="Matricule" nom="matricule">
            <p class="rounded-lg border border-dashed border-gray-300 px-3 py-2 font-mono text-sm text-gray-500 dark:border-white/15">{{ $modification ? $eleve->matricule : 'Attribué à l\'enregistrement' }}</p>
        </x-ui.champ>
    </x-ui.section>

    <x-ui.section titre="Coordonnées" description="L'e-mail sert d'identifiant de connexion à l'application mobile : il doit être unique.">
        <x-ui.champ label="E-mail" nom="email" requis>
            <input id="email" type="email" name="email" value="{{ $valeur('email') }}" required maxlength="255" autocomplete="off" class="{{ Ui::CHAMP }}">
        </x-ui.champ>
        <x-ui.champ label="Téléphone" nom="telephone" aide="Chiffres, espaces, + et - seulement.">
            <input id="telephone" type="tel" name="telephone" value="{{ $valeur('telephone') }}" inputmode="tel" pattern="[0-9\s\+\-]{6,20}" class="{{ Ui::CHAMP }}">
        </x-ui.champ>
        <x-ui.champ label="Adresse" nom="adresse" requis class="sm:col-span-full">
            <textarea id="adresse" name="adresse" rows="2" required class="{{ Ui::CHAMP }}">{{ $valeur('adresse') }}</textarea>
        </x-ui.champ>
    </x-ui.section>

    <x-ui.section titre="Scolarité" :description="$modification ? 'Choisir une classe crée une nouvelle inscription pour l\'année en cours et clôt l\'inscription actuelle.' : 'Choisir une classe inscrit l\'élève pour l\'année ' . ($anneeScolaireActive?->nom ?? 'en cours') . '. Vous pouvez aussi l\'inscrire plus tard.'">
        @if($modification)
            <div class="sm:col-span-full">
                <p class="{{ Ui::ETIQUETTE }}">Inscription actuelle</p>
                @if($inscriptionActive)
                    <p class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"><x-ui.badge couleur="vert">Active</x-ui.badge> {{ $inscriptionActive->classe?->nom }}</p>
                @else
                    <p class="text-sm text-gray-500">Aucune inscription active.</p>
                @endif
            </div>
        @endif
        <x-ui.champ :label="$modification ? 'Changer de classe' : 'Classe'" :nom="$champClasse" class="sm:col-span-full">
            <select id="{{ $champClasse }}" name="{{ $champClasse }}" class="{{ Ui::CHAMP }}">
                <option value="">{{ $modification ? 'Ne pas changer' : 'Inscrire plus tard' }}</option>
                @foreach($classesParAnnee as $annee => $liste)
                    <optgroup label="{{ $annee }}">
                        @foreach($liste as $classe)<option value="{{ $classe->id }}" @selected(old($champClasse) == $classe->id)>{{ $classe->nom }}</option>@endforeach
                    </optgroup>
                @endforeach
            </select>
        </x-ui.champ>
        @if($modification)
            <x-ui.interrupteur nom="statut" :valeur="(bool) $eleve->statut" label="Élève actif" aide="Un élève inactif n'apparaît plus dans les listes d'appel." class="sm:col-span-full" />
        @endif
    </x-ui.section>

    <x-ui.section titre="Photo" description="Pour la carte scolaire et la fiche. JPEG, PNG ou GIF, 2 Mo au plus." :colonnes="1">
        <div class="flex items-center gap-5">
            <span class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-full bg-gray-100 text-gray-400 dark:bg-white/5">
                <template x-if="apercu"><img :src="apercu" alt="" class="h-full w-full object-cover"></template>
                @if($eleve->photo)
                    <img x-show="!apercu" src="{{ Storage::url($eleve->photo) }}" alt="" class="h-full w-full object-cover">
                @else
                    <svg x-show="!apercu" class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.1a7.5 7.5 0 0115 0"/></svg>
                @endif
            </span>
            <x-ui.champ :label="$eleve->photo ? 'Remplacer la photo' : 'Choisir une photo'" nom="photo" class="flex-1">
                <input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/gif"
                       @change="const f = $event.target.files[0]; apercu = f ? URL.createObjectURL(f) : null"
                       class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-full file:border-0 file:bg-primary-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-primary-700 hover:file:bg-primary-100 dark:text-gray-400 dark:file:bg-primary-500/10 dark:file:text-primary-300">
            </x-ui.champ>
        </div>
    </x-ui.section>

    @if($modification && $eleve->user)
        <x-ui.section titre="Compte de connexion" :description="'Identifiant : ' . $eleve->user->email . '. Le nom et l\'e-mail du compte suivent la fiche.'">
            <x-ui.interrupteur nom="update_user" :valeur="false" modele="motDePasse" label="Donner un nouveau mot de passe" aide="L'élève devra le changer à sa prochaine connexion." class="sm:col-span-full" />
            <template x-if="motDePasse">
                <div class="contents">
                    <x-ui.champ label="Nouveau mot de passe" nom="password" requis>
                        <input id="password" type="password" name="password" minlength="6" autocomplete="new-password" required class="{{ Ui::CHAMP }}">
                    </x-ui.champ>
                    <x-ui.champ label="Confirmation" nom="password_confirmation" requis>
                        <input id="password_confirmation" type="password" name="password_confirmation" minlength="6" autocomplete="new-password" required class="{{ Ui::CHAMP }}">
                    </x-ui.champ>
                </div>
            </template>
        </x-ui.section>
    @elseif(! $modification)
        <x-ui.section titre="Compte de connexion" description="Créé automatiquement avec l'e-mail ci-dessus." :colonnes="1">
            <p class="text-sm text-gray-600 dark:text-gray-400">Un mot de passe provisoire est généré et envoyé par e-mail à l'élève. Il devra le changer à sa première connexion.</p>
        </x-ui.section>
    @endif

    <x-ui.pied-formulaire :annuler="$modification ? route('admin.eleves.show', $eleve) : route('admin.eleves.index')">
        {{ $modification ? 'Enregistrer les modifications' : 'Créer l\'élève' }}
    </x-ui.pied-formulaire>
</form>
@endsection
