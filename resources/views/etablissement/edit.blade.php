@extends('layouts.app')

@section('title', 'Mon établissement')
@section('sous-titre', 'L\'identité de l\'école, imprimée sur les documents, et les réglages de l\'année.')

@php
    $images = [
        'logo' => ['Logo', 'Imprimé en haut de tous les documents.'],
        'cachet' => ['Cachet', 'Imprimé à côté de la signature du responsable.'],
        'signature' => ['Signature du responsable', 'Imprimée sur les bulletins et les certificats.'],
    ];
@endphp

@section('content')
<div class="space-y-10">
    <form method="POST" action="{{ route('admin.etablissement.update') }}" enctype="multipart/form-data" class="space-y-8">
        @csrf
        @method('PUT')

        <x-ui.section titre="Identité" description="Telle qu'elle apparaît en haut des bulletins, certificats et reçus.">
            @include('etablissement._champs')
        </x-ui.section>

        <x-ui.section titre="Images des documents" description="PNG ou JPG, 2 Mo au maximum. Un fond transparent ou blanc donne le meilleur résultat." :colonnes="3">
            @foreach($images as $nom => [$libelle, $aide])
                @php $apercu = $etablissement->image($nom); @endphp
                <div>
                    <label for="{{ $nom }}" class="{{ \App\Support\Ui::ETIQUETTE }}">{{ $libelle }}</label>
                    <div class="flex h-28 items-center justify-center rounded-lg border border-dashed border-gray-300 bg-white p-2 dark:border-white/15">
                        @if($apercu)<img src="{{ $apercu }}" alt="{{ $libelle }} actuel" class="max-h-full max-w-full">@else<span class="text-sm text-gray-400">Aucune image</span>@endif
                    </div>
                    <input id="{{ $nom }}" name="{{ $nom }}" type="file" accept="image/png,image/jpeg" class="mt-2 block w-full text-xs text-gray-600 file:mr-2 file:rounded-full file:border-0 file:bg-primary-50 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-primary-700 dark:text-gray-400 dark:file:bg-primary-500/10 dark:file:text-primary-300">
                    <p class="mt-1 text-xs text-gray-500">{{ $aide }}</p>
                    @if($apercu)
                        <label class="mt-2 flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400"><input type="checkbox" name="retirer_{{ $nom }}" value="1" class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500"> Retirer cette image</label>
                    @endif
                    @error($nom)<p class="mt-1 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </x-ui.section>

        <x-ui.pied-formulaire>Enregistrer</x-ui.pied-formulaire>
    </form>

    @php
        $champ = \App\Support\Ui::CHAMP;
        $fige = !$etablissement->periodesModifiables();
    @endphp
    <form method="POST" action="{{ route('admin.etablissement.reglages') }}" class="scroll-mt-24 space-y-8" id="reglages">
        @csrf
        @method('PUT')
        <x-ui.section titre="Réglages" description="Découpage de l'année, notation et matricules.">
            <div>
                <label for="systeme_periodes" class="{{ \App\Support\Ui::ETIQUETTE }}">Découpage de l'année</label>
                @if($fige)<input type="hidden" name="systeme_periodes" value="{{ $etablissement->systeme_periodes }}">@endif
                <select id="systeme_periodes" @if(!$fige) name="systeme_periodes" @endif @disabled($fige) class="{{ $champ }}">
                    <option value="trimestre" @selected(old('systeme_periodes', $etablissement->systeme_periodes) === 'trimestre')>3 trimestres</option>
                    <option value="semestre" @selected(old('systeme_periodes', $etablissement->systeme_periodes) === 'semestre')>2 semestres</option>
                </select>
                @if($fige)<p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Modifiable à la prochaine année scolaire : des évaluations existent déjà.</p>@endif
                @error('systeme_periodes', 'reglages')<p class="mt-1 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="note_max" class="{{ \App\Support\Ui::ETIQUETTE }}">Note maximale</label>
                <select id="note_max" name="note_max" class="{{ $champ }}">
                    @foreach(\App\Models\Etablissement::NOTES_MAX as $n)
                        <option value="{{ $n }}" @selected((int) old('note_max', $etablissement->note_max) === $n)>{{ $n }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Utilisée sur les bulletins, certificats et relevés, et proposée pour les nouvelles évaluations. Les écrans de suivi et l'application mobile restent sur 20.</p>
                @error('note_max', 'reglages')<p class="mt-1 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="seuil_passage" class="{{ \App\Support\Ui::ETIQUETTE }}">Moyenne de passage</label>
                <input id="seuil_passage" name="seuil_passage" type="number" step="0.01" min="0.01" required value="{{ old('seuil_passage', $etablissement->seuil_passage) }}" class="{{ $champ }}">
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Sur la note maximale choisie. Elle décide du certificat de réussite et du taux de réussite.</p>
                @error('seuil_passage', 'reglages')<p class="mt-1 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="monnaie" class="{{ \App\Support\Ui::ETIQUETTE }}">Monnaie</label>
                <input id="monnaie" name="monnaie" required maxlength="10" value="{{ old('monnaie', $etablissement->monnaie) }}" class="{{ $champ }}">
                @error('monnaie', 'reglages')<p class="mt-1 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="prefixe_matricule" class="{{ \App\Support\Ui::ETIQUETTE }}">Préfixe des matricules</label>
                <input id="prefixe_matricule" name="prefixe_matricule" required maxlength="10" value="{{ old('prefixe_matricule', $etablissement->prefixe_matricule) }}" class="{{ $champ }} uppercase font-mono">
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Un changement ne concerne que les prochains matricules.</p>
                @error('prefixe_matricule', 'reglages')<p class="mt-1 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
        </x-ui.section>
        <x-ui.pied-formulaire>Enregistrer les réglages</x-ui.pied-formulaire>
    </form>

    @php
        [$carteC1, $carteC2] = $etablissement->carteCouleurs();
        $carteDefaut = ['c1' => strtolower($etablissement->couleurPrincipale()), 'c2' => \App\Support\FondCarte::accentPar($etablissement->couleurPrincipale())];
    @endphp
    <form method="POST" action="{{ route('admin.etablissement.carte') }}" id="carte" class="scroll-mt-24 space-y-8"
          x-data="{
              modele: @js(old('carte_modele', $etablissement->carteModele())),
              c1: @js(old('carte_couleur', $carteC1)),
              c2: @js(old('carte_couleur2', $carteC2)),
              defaut: @js($carteDefaut),
              src: '',
              minuteur: null,
              base: @js(route('admin.etablissement.carte.apercu')),
              actualiser() {
                  clearTimeout(this.minuteur);
                  this.minuteur = setTimeout(() => { this.src = this.base + '?' + new URLSearchParams({ modele: this.modele, c1: this.c1, c2: this.c2 }); }, 350);
              },
          }"
          x-init="src = base + '?' + new URLSearchParams({ modele, c1, c2 }); $watch('modele', () => actualiser()); $watch('c1', () => actualiser()); $watch('c2', () => actualiser())">
        @csrf
        @method('PUT')
        <x-ui.section titre="Carte scolaire" description="Modèle et couleurs des cartes imprimées depuis la fiche d'un élève ou d'une classe." :colonnes="1">

            <fieldset>
                <legend class="{{ \App\Support\Ui::ETIQUETTE }}">Modèle</legend>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    @foreach(\App\Support\FondCarte::MODELES as $cle => [$nomModele, $sens])
                        <label class="cursor-pointer rounded-lg border px-3 py-2.5 text-sm transition"
                               :class="modele === @js($cle) ? 'border-primary-600 bg-primary-50 text-primary-800 dark:bg-primary-500/10 dark:text-primary-200' : 'border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-white/15 dark:text-gray-300 dark:hover:bg-white/5'">
                            <input type="radio" name="carte_modele" value="{{ $cle }}" x-model="modele" class="sr-only">
                            <span class="block font-semibold">{{ $nomModele }}</span>
                            <span class="block text-xs opacity-75">{{ $sens === 'vertical' ? 'Verticale' : 'Horizontale' }}</span>
                        </label>
                    @endforeach
                </div>
                @error('carte_modele', 'carte')<p class="mt-1 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </fieldset>

            <div class="flex flex-wrap items-end gap-5">
                <div>
                    <label for="carte_couleur" class="{{ \App\Support\Ui::ETIQUETTE }}">Couleur principale</label>
                    <input id="carte_couleur" name="carte_couleur" type="color" x-model.lazy="c1" class="h-10 w-20 cursor-pointer rounded-lg border border-gray-300 bg-white p-1">
                    @error('carte_couleur', 'carte')<p class="mt-1 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="carte_couleur2" class="{{ \App\Support\Ui::ETIQUETTE }}">Couleur d'accent</label>
                    <input id="carte_couleur2" name="carte_couleur2" type="color" x-model.lazy="c2" class="h-10 w-20 cursor-pointer rounded-lg border border-gray-300 bg-white p-1">
                    @error('carte_couleur2', 'carte')<p class="mt-1 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                </div>
                <button type="button" x-show="c1 !== defaut.c1 || c2 !== defaut.c2" @click="c1 = defaut.c1; c2 = defaut.c2"
                        class="text-sm font-medium text-primary-700 hover:underline dark:text-primary-300">Reprendre les couleurs de l'école</button>
            </div>

            <div>
                <p class="{{ \App\Support\Ui::ETIQUETTE }}">Aperçu <span class="font-normal text-gray-600">(exemple fictif)</span></p>
                <div class="rounded-lg bg-gray-100 dark:bg-gray-800">
                    <iframe :src="src" title="Aperçu de la carte scolaire" class="block w-full h-[22rem] sm:h-[28rem]" loading="lazy"></iframe>
                </div>
                <p class="mt-2 text-xs text-gray-500">Le rendu imprimé peut varier légèrement. Les cartes sont toujours recto-verso, avec un QR code de vérification.</p>
            </div>
        </x-ui.section>
        <x-ui.pied-formulaire>Enregistrer la carte</x-ui.pied-formulaire>
    </form>

    @php $abonnement = app(\App\Services\AbonnementService::class)->situation($etablissement->id); @endphp
    @if($abonnement['etat'] !== 'libre')
        <x-ui.section titre="Abonnement GEST'PARC" :colonnes="1">
            <p class="flex flex-wrap items-center gap-2 text-sm"><strong class="text-gray-900 dark:text-white">{{ $abonnement['formule'] }}</strong> @include('plateforme._abonnement-etat', ['s' => $abonnement])</p>
            @if($abonnement['max_eleves'])<p class="text-sm text-gray-600 dark:text-gray-400">{{ $abonnement['max_eleves'] }} élèves inscrits au maximum.</p>@endif
        </x-ui.section>
    @endif

    <x-ui.section titre="Aperçu sur un document" description="D'après les informations enregistrées." :colonnes="1">
        <div class="overflow-x-auto">
            <div style="min-width:560px; background:#fff; color:#111; border:1px solid #d1d5db; padding:20px; font-size:11px;">
                @include('documents.entete-officiel', ['ecole' => $etablissement])
                <div style="height:40px;"></div>
                <div style="width:45%; margin-left:auto; text-align:center;">
                    <strong>{{ $etablissement->responsable_libelle }}</strong>
                    @include('documents.signature', ['ecole' => $etablissement])
                </div>
            </div>
        </div>
    </x-ui.section>
</div>
@endsection
