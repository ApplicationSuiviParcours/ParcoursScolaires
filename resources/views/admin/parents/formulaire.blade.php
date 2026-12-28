@extends('layouts.app')

@php
    use App\Support\Ui;
    $modification = $parent->exists;
    $valeur = fn (string $champ) => old($champ, $parent->{$champ});
    $liens = ['pere' => 'Père', 'mere' => 'Mère', 'tuteur' => 'Tuteur', 'autre' => 'Autre'];
    $choisis = array_map('intval', old('eleve_ids', $elevesIds));
    $liensChoisis = old('liens_parentaux', $liensExistants);
    $retour = $modification ? route('admin.parents.show', $parent) : route('admin.parents.index');
@endphp

@section('title', $modification ? 'Modifier le parent' : 'Nouveau parent')
@section('sous-titre', $modification ? $parent->prenom . ' ' . $parent->nom . ' · ' . $parent->matricule : 'Son compte pour l\'application mobile est créé en même temps.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="$retour">Retour</x-ui.bouton>
@endsection

@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $modification ? route('admin.parents.update', $parent) : route('admin.parents.store') }}" class="space-y-8" x-data="{ apercu: null }">
    @csrf
    @if($modification) @method('PUT') @endif
    @if(request('return_to'))<input type="hidden" name="return_to" value="{{ request('return_to') }}">@endif

    @if($errors->any())
        <x-ui.alerte type="erreur">Le formulaire contient {{ $errors->count() }} erreur(s) : elles sont indiquées sous les champs concernés.</x-ui.alerte>
    @endif

    <x-ui.section titre="Identité" description="Le matricule est attribué automatiquement.">
        <x-ui.champ label="Nom" nom="nom" requis><input id="nom" name="nom" value="{{ $valeur('nom') }}" required maxlength="255" class="{{ Ui::CHAMP }}"></x-ui.champ>
        <x-ui.champ label="Prénom(s)" nom="prenom" requis><input id="prenom" name="prenom" value="{{ $valeur('prenom') }}" required maxlength="255" class="{{ Ui::CHAMP }}"></x-ui.champ>
        <x-ui.champ label="Genre" nom="genre" requis>
            <div class="flex gap-2">
                @foreach(['m' => 'Homme', 'f' => 'Femme'] as $code => $libelle)
                    <label class="flex flex-1 cursor-pointer items-center gap-2 rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-700 has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50 has-[:checked]:text-primary-700 dark:border-white/15 dark:text-gray-300 dark:has-[:checked]:bg-primary-500/10 dark:has-[:checked]:text-primary-300">
                        <input type="radio" name="genre" value="{{ $code }}" required @checked($valeur('genre') === $code) class="h-4 w-4 border-gray-300 text-primary-600 focus:ring-primary-500"> {{ $libelle }}
                    </label>
                @endforeach
            </div>
        </x-ui.champ>
        <x-ui.champ label="Profession" nom="profession"><input id="profession" name="profession" value="{{ $valeur('profession') }}" maxlength="255" class="{{ Ui::CHAMP }}"></x-ui.champ>
        <x-ui.champ label="Date de naissance" nom="date_naissance">
            <input id="date_naissance" type="date" name="date_naissance" value="{{ old('date_naissance', $parent->date_naissance?->toDateString()) }}" max="{{ today()->toDateString() }}" class="{{ Ui::CHAMP }}">
        </x-ui.champ>
        <x-ui.champ label="Lieu de naissance" nom="lieu_naissance"><input id="lieu_naissance" name="lieu_naissance" value="{{ $valeur('lieu_naissance') }}" maxlength="255" class="{{ Ui::CHAMP }}"></x-ui.champ>
    </x-ui.section>

    <x-ui.section titre="Coordonnées" description="Sans e-mail, aucun identifiant ne peut lui être envoyé : il faudra les lui remettre en main propre.">
        <x-ui.champ label="Téléphone" nom="telephone" requis aide="Chiffres, espaces, + et - seulement."><input id="telephone" type="tel" name="telephone" value="{{ $valeur('telephone') }}" required pattern="[0-9\s\+\-]{6,20}" class="{{ Ui::CHAMP }}"></x-ui.champ>
        <x-ui.champ label="E-mail" nom="email"><input id="email" type="email" name="email" value="{{ $valeur('email') }}" maxlength="255" autocomplete="off" class="{{ Ui::CHAMP }}"></x-ui.champ>
        <x-ui.champ label="Adresse" nom="adresse" requis class="sm:col-span-full"><textarea id="adresse" name="adresse" rows="2" required maxlength="500" class="{{ Ui::CHAMP }}">{{ $valeur('adresse') }}</textarea></x-ui.champ>
    </x-ui.section>

    <x-ui.section titre="Enfants" description="Cochez les élèves dont il est responsable et précisez le lien." :colonnes="1">
        <div x-data="{ q: '' }">
            <label for="filtre-eleves" class="sr-only">Chercher un élève</label>
            <input id="filtre-eleves" type="search" x-model="q" placeholder="Chercher un élève par nom ou matricule…" class="{{ Ui::CHAMP }}">
            <ul class="mt-3 max-h-96 divide-y divide-gray-100 overflow-y-auto rounded-lg border border-gray-200 dark:divide-white/5 dark:border-white/10">
                @forelse($eleves->sortByDesc(fn ($e) => in_array($e->id, $choisis)) as $eleve)
                    @php $coche = in_array($eleve->id, $choisis); @endphp
                    <li x-data="{ coche: @js($coche) }" x-show="!q || @js(mb_strtolower($eleve->nom . ' ' . $eleve->prenom . ' ' . $eleve->matricule)).includes(q.toLowerCase())"
                        class="flex flex-col gap-2 px-3 py-2.5 sm:flex-row sm:items-center" :class="coche && 'bg-primary-50/60 dark:bg-primary-500/5'">
                        <label class="flex min-w-0 flex-1 cursor-pointer items-center gap-3 text-sm">
                            <input type="checkbox" name="eleve_ids[]" value="{{ $eleve->id }}" x-model="coche" @checked($coche) class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                            <span class="min-w-0">
                                <span class="font-medium text-gray-900 dark:text-white">{{ $eleve->nom }} {{ $eleve->prenom }}</span>
                                <span class="text-xs text-gray-500">{{ collect([$eleve->classe?->nom, $eleve->matricule])->filter()->implode(' · ') }}</span>
                            </span>
                        </label>
                        <label class="sr-only" for="lien_{{ $eleve->id }}">Lien avec {{ $eleve->prenom }}</label>
                        <select id="lien_{{ $eleve->id }}" name="liens_parentaux[{{ $eleve->id }}]" :disabled="!coche" @disabled(! $coche) class="{{ Ui::CHAMP }} py-1.5 sm:w-36 disabled:opacity-40">
                            @foreach($liens as $code => $libelle)<option value="{{ $code }}" @selected(($liensChoisis[$eleve->id] ?? null) === $code)>{{ $libelle }}</option>@endforeach
                        </select>
                    </li>
                @empty
                    <li class="px-3 py-6 text-center text-sm text-gray-500">Aucun élève enregistré.</li>
                @endforelse
            </ul>
            @error('eleve_ids')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    </x-ui.section>

    <x-ui.section titre="Photo" description="JPEG, PNG ou GIF, 2 Mo au plus." :colonnes="1">
        <div class="flex items-center gap-5">
            <span class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-full bg-gray-100 text-gray-400 dark:bg-white/5">
                <template x-if="apercu"><img :src="apercu" alt="" class="h-full w-full object-cover"></template>
                @if($parent->photo)<img x-show="!apercu" src="{{ Storage::url($parent->photo) }}" alt="" class="h-full w-full object-cover">
                @else<svg x-show="!apercu" class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.1a7.5 7.5 0 0115 0"/></svg>@endif
            </span>
            <x-ui.champ :label="$parent->photo ? 'Remplacer la photo' : 'Choisir une photo'" nom="photo" class="flex-1">
                <input id="photo" type="file" name="photo" accept="image/*" @change="const f = $event.target.files[0]; apercu = f ? URL.createObjectURL(f) : null"
                       class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-full file:border-0 file:bg-primary-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-primary-700 hover:file:bg-primary-100 dark:text-gray-400 dark:file:bg-primary-500/10 dark:file:text-primary-300">
            </x-ui.champ>
        </div>
    </x-ui.section>

    <x-ui.section titre="Compte et remarques" :description="$modification ? 'Un parent inactif ne peut plus se connecter à l\'application.' : 'Un mot de passe provisoire est généré ; il devra le changer à la première connexion.'" :colonnes="1">
        <x-ui.interrupteur nom="statut" :valeur="$modification ? (bool) $parent->statut : true" label="Parent actif" />
        <x-ui.champ label="Remarques" nom="notes" aide="Visible seulement par l'administration."><textarea id="notes" name="notes" rows="3" maxlength="1000" class="{{ Ui::CHAMP }}">{{ $valeur('notes') }}</textarea></x-ui.champ>
    </x-ui.section>

    <x-ui.pied-formulaire :annuler="$retour">{{ $modification ? 'Enregistrer les modifications' : 'Créer le parent' }}</x-ui.pied-formulaire>
</form>
@endsection
