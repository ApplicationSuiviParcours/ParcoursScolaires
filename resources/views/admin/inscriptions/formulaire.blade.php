@extends('layouts.app')

@php
    use App\Support\Ui;
    $i = $inscription;
    $modification = $i->exists;
    $retour = $modification ? route('admin.inscriptions.show', $i) : route('admin.inscriptions.index');
    $listeEleves = $eleves->mapWithKeys(fn ($e) => [$e->id => $e->nom . ' ' . $e->prenom . ' · ' . $e->matricule]);
    $nouveau = old('is_new_eleve', request('is_new_eleve', '1'));
    $choixParent = old('is_new_parent') == '1' ? 'nouveau' : (old('parent_id', request('parent_created_id')) ? 'existant' : 'aucun');
    $radio = 'flex flex-1 cursor-pointer items-start gap-3 rounded-lg border border-gray-300 p-3 text-sm has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50 dark:border-white/15 dark:has-[:checked]:bg-primary-500/10';
@endphp

@section('title', $modification ? 'Modifier l\'inscription' : 'Nouvelle inscription')
@section('sous-titre', $modification ? ($i->eleve?->prenom . ' ' . $i->eleve?->nom . ' · ' . $i->anneeScolaire?->nom) : 'Inscrire un nouvel élève, ou réinscrire un élève déjà connu pour une nouvelle année.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="$retour">Retour</x-ui.bouton>
@endsection

@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $modification ? route('admin.inscriptions.update', $i) : route('admin.inscriptions.store') }}" class="space-y-8"
      x-data="{
          nouveau: @js((string) $nouveau), parent: @js($choixParent), apercu: null,
          annee: @js((string) old('annee_scolaire_id', $i->annee_scolaire_id)), classe: @js((string) old('classe_id', $i->classe_id)),
          classes: @js($classes),
          get classesAnnee() { return this.classes.filter(c => ! c.annee || String(c.annee) === this.annee) },
      }">
    @csrf
    @if($modification) @method('PUT') @endif

    @if($errors->any())
        <x-ui.alerte type="erreur">{{ $errors->first('error') ?: 'Le formulaire contient ' . $errors->count() . ' erreur(s) : elles sont indiquées sous les champs concernés.' }}</x-ui.alerte>
    @endif

    @unless($modification)
        <x-ui.section titre="Élève" description="Un élève déjà enregistré est réinscrit : l'année choisie doit suivre sa dernière inscription." :colonnes="1">
            <div class="flex flex-col gap-3 sm:flex-row">
                <label class="{{ $radio }}">
                    <input type="radio" name="is_new_eleve" value="1" x-model="nouveau" class="mt-0.5 h-4 w-4 border-gray-300 text-primary-600 focus:ring-primary-500">
                    <span><span class="block font-medium text-gray-900 dark:text-white">Nouvel élève</span><span class="text-gray-500">Sa fiche et son compte sont créés.</span></span>
                </label>
                <label class="{{ $radio }}">
                    <input type="radio" name="is_new_eleve" value="0" x-model="nouveau" class="mt-0.5 h-4 w-4 border-gray-300 text-primary-600 focus:ring-primary-500">
                    <span><span class="block font-medium text-gray-900 dark:text-white">Élève déjà enregistré</span><span class="text-gray-500">Réinscription pour une nouvelle année.</span></span>
                </label>
            </div>
            <template x-if="nouveau === '0'">
                <x-ui.champ label="Élève" nom="eleve_id" requis>
                    <x-ui.choix nom="eleve_id" :options="$listeEleves" :valeur="old('eleve_id', $i->eleve_id)" requis texte="Chercher par nom ou matricule…" />
                </x-ui.champ>
            </template>
        </x-ui.section>

        <template x-if="nouveau === '1'">
            <div class="space-y-8">
                <x-ui.section titre="Identité du nouvel élève" description="Le matricule est attribué automatiquement.">
                    <x-ui.champ label="Nom" nom="nom" requis><input id="nom" name="nom" value="{{ old('nom') }}" required maxlength="255" class="{{ Ui::CHAMP }}"></x-ui.champ>
                    <x-ui.champ label="Prénom(s)" nom="prenom" requis><input id="prenom" name="prenom" value="{{ old('prenom') }}" required maxlength="255" class="{{ Ui::CHAMP }}"></x-ui.champ>
                    <x-ui.champ label="Date de naissance" nom="date_naissance" requis><input id="date_naissance" type="date" name="date_naissance" value="{{ old('date_naissance') }}" required max="{{ today()->toDateString() }}" class="{{ Ui::CHAMP }}"></x-ui.champ>
                    <x-ui.champ label="Lieu de naissance" nom="lieu_naissance" requis><input id="lieu_naissance" name="lieu_naissance" value="{{ old('lieu_naissance') }}" required maxlength="255" class="{{ Ui::CHAMP }}"></x-ui.champ>
                    <x-ui.champ label="Genre" nom="genre" requis>
                        <div class="flex gap-2">
                            @foreach(['m' => 'Garçon', 'f' => 'Fille'] as $code => $libelle)
                                <label class="flex flex-1 cursor-pointer items-center gap-2 rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-700 has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50 has-[:checked]:text-primary-700 dark:border-white/15 dark:text-gray-300 dark:has-[:checked]:bg-primary-500/10 dark:has-[:checked]:text-primary-300">
                                    <input type="radio" name="genre" value="{{ $code }}" required @checked(old('genre') === $code) class="h-4 w-4 border-gray-300 text-primary-600 focus:ring-primary-500"> {{ $libelle }}
                                </label>
                            @endforeach
                        </div>
                    </x-ui.champ>
                    <x-ui.champ label="E-mail" nom="email" aide="Pour lui envoyer ses identifiants."><input id="email" type="email" name="email" value="{{ old('email') }}" maxlength="255" class="{{ Ui::CHAMP }}"></x-ui.champ>
                    <x-ui.champ label="Adresse" nom="adresse" requis class="sm:col-span-full"><input id="adresse" name="adresse" value="{{ old('adresse') }}" required maxlength="255" class="{{ Ui::CHAMP }}"></x-ui.champ>
                    <x-ui.champ label="Photo" nom="photo" class="sm:col-span-full" aide="JPEG ou PNG, 2 Mo au plus.">
                        <div class="flex items-center gap-4">
                            <template x-if="apercu"><img :src="apercu" alt="" class="h-12 w-12 rounded-full object-cover"></template>
                            <input id="photo" type="file" name="photo" accept="image/jpeg,image/png" @change="const f = $event.target.files[0]; apercu = f ? URL.createObjectURL(f) : null"
                                   class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-full file:border-0 file:bg-primary-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-primary-700 hover:file:bg-primary-100 dark:text-gray-400 dark:file:bg-primary-500/10 dark:file:text-primary-300">
                        </div>
                    </x-ui.champ>
                </x-ui.section>
            </div>
        </template>
    @else
        <x-ui.section titre="Élève" :colonnes="1">
            <x-ui.champ label="Élève" nom="eleve_id" requis>
                <x-ui.choix nom="eleve_id" :options="$listeEleves" :valeur="old('eleve_id', $i->eleve_id)" requis texte="Chercher par nom ou matricule…" />
            </x-ui.champ>
        </x-ui.section>
    @endunless

    <x-ui.section titre="Classe" description="Seules les classes de l'année choisie sont proposées, avec les places restantes.">
        <x-ui.champ label="Année scolaire" nom="annee_scolaire_id" requis>
            <select id="annee_scolaire_id" name="annee_scolaire_id" x-model="annee" required class="{{ Ui::CHAMP }}">
                @foreach($anneesScolaires as $a)<option value="{{ $a->id }}">{{ $a->nom }}{{ $a->active ? ' (active)' : '' }}</option>@endforeach
            </select>
        </x-ui.champ>
        <x-ui.champ label="Classe" nom="classe_id" requis>
            <select id="classe_id" name="classe_id" x-model="classe" required class="{{ Ui::CHAMP }}">
                <option value="">Choisir…</option>
                <template x-for="c in classesAnnee" :key="c.id">
                    <option :value="c.id" :selected="String(c.id) === classe" :disabled="c.places === 0 && String(c.id) !== classe" x-text="c.nom + (c.places === null ? '' : (c.places === 0 ? ' · complète' : ' · ' + c.places + ' place(s)'))"></option>
                </template>
            </select>
        </x-ui.champ>
        <x-ui.champ label="Date d'inscription" nom="date_inscription" requis>
            <input id="date_inscription" type="date" name="date_inscription" value="{{ old('date_inscription', $i->date_inscription?->toDateString()) }}" required class="{{ Ui::CHAMP }}">
        </x-ui.champ>
        <div class="flex items-end pb-2">
            <x-ui.interrupteur nom="statut" :valeur="$modification ? $i->estActive() : true" label="Inscription confirmée" aide="Sinon elle reste en attente." />
        </div>
        <x-ui.champ label="Observation" nom="observation" class="sm:col-span-full"><textarea id="observation" name="observation" rows="2" class="{{ Ui::CHAMP }}">{{ old('observation', $i->observation) }}</textarea></x-ui.champ>
    </x-ui.section>

    @unless($modification)
        <x-ui.section titre="Parent" description="Facultatif. Le parent suivra l'élève depuis l'application mobile ; un nouveau parent reçoit son propre compte." :colonnes="1">
            <div class="flex flex-col gap-3 sm:flex-row">
                <label class="{{ $radio }}"><input type="radio" x-model="parent" value="aucun" class="mt-0.5 h-4 w-4 border-gray-300 text-primary-600 focus:ring-primary-500"><span class="font-medium text-gray-900 dark:text-white">Plus tard</span></label>
                <label class="{{ $radio }}"><input type="radio" x-model="parent" value="existant" class="mt-0.5 h-4 w-4 border-gray-300 text-primary-600 focus:ring-primary-500"><span class="font-medium text-gray-900 dark:text-white">Parent déjà enregistré</span></label>
                <label class="{{ $radio }}" x-show="nouveau === '1'"><input type="radio" x-model="parent" value="nouveau" class="mt-0.5 h-4 w-4 border-gray-300 text-primary-600 focus:ring-primary-500"><span class="font-medium text-gray-900 dark:text-white">Nouveau parent</span></label>
            </div>
            <template x-if="parent === 'existant'">
                <x-ui.champ label="Parent" nom="parent_id" requis>
                    <x-ui.choix nom="parent_id" :options="$parents->mapWithKeys(fn ($p) => [$p->id => $p->nom . ' ' . $p->prenom . ($p->telephone ? ' · ' . $p->telephone : '')])" :valeur="old('parent_id', request('parent_created_id'))" requis texte="Chercher un parent…" />
                </x-ui.champ>
            </template>
            <template x-if="parent === 'nouveau' && nouveau === '1'">
                <div class="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2">
                    <input type="hidden" name="is_new_parent" value="1">
                    <x-ui.champ label="Nom" nom="parent_nom" requis><input id="parent_nom" name="parent_nom" value="{{ old('parent_nom') }}" required maxlength="255" class="{{ Ui::CHAMP }}"></x-ui.champ>
                    <x-ui.champ label="Prénom(s)" nom="parent_prenom" requis><input id="parent_prenom" name="parent_prenom" value="{{ old('parent_prenom') }}" required maxlength="255" class="{{ Ui::CHAMP }}"></x-ui.champ>
                    <x-ui.champ label="Genre" nom="parent_genre" requis>
                        <select id="parent_genre" name="parent_genre" required class="{{ Ui::CHAMP }}"><option value="">Choisir…</option><option value="m" @selected(old('parent_genre') === 'm')>Homme</option><option value="f" @selected(old('parent_genre') === 'f')>Femme</option></select>
                    </x-ui.champ>
                    <x-ui.champ label="Téléphone" nom="parent_telephone" requis><input id="parent_telephone" type="tel" name="parent_telephone" value="{{ old('parent_telephone') }}" required maxlength="20" class="{{ Ui::CHAMP }}"></x-ui.champ>
                    <x-ui.champ label="E-mail" nom="parent_email"><input id="parent_email" type="email" name="parent_email" value="{{ old('parent_email') }}" maxlength="255" class="{{ Ui::CHAMP }}"></x-ui.champ>
                    <x-ui.champ label="Profession" nom="parent_profession"><input id="parent_profession" name="parent_profession" value="{{ old('parent_profession') }}" maxlength="255" class="{{ Ui::CHAMP }}"></x-ui.champ>
                    <x-ui.champ label="Adresse" nom="parent_adresse" requis class="sm:col-span-full"><input id="parent_adresse" name="parent_adresse" value="{{ old('parent_adresse') }}" required maxlength="500" class="{{ Ui::CHAMP }}"></x-ui.champ>
                </div>
            </template>
        </x-ui.section>
    @endunless

    <x-ui.pied-formulaire :annuler="$retour">{{ $modification ? 'Enregistrer les modifications' : 'Inscrire' }}</x-ui.pied-formulaire>
</form>
@endsection
