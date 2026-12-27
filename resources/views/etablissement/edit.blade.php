@extends('layouts.app')

@section('title', 'Mon établissement')

@php
    $images = [
        'logo' => ['Logo', 'Imprimé en haut de tous les documents.'],
        'cachet' => ['Cachet', 'Imprimé à côté de la signature du responsable.'],
        'signature' => ['Signature du responsable', 'Imprimée sur les bulletins et les certificats.'],
    ];
@endphp

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <form method="POST" action="{{ route('admin.etablissement.update') }}" enctype="multipart/form-data" class="bg-white rounded-xl border border-gray-200 shadow-sm">
        @csrf
        @method('PUT')

        <div class="p-5 sm:p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
            <h2 class="sm:col-span-2 text-base font-bold text-gray-900">Identité</h2>
            @include('etablissement._champs')
        </div>

        <div class="p-5 sm:p-6 border-t border-gray-200">
            <h2 class="text-base font-bold text-gray-900">Images des documents</h2>
            <p class="mt-1 text-sm text-gray-600">PNG ou JPG, 2 Mo au maximum. Un fond transparent ou blanc donne le meilleur résultat.</p>

            <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-5">
                @foreach($images as $nom => [$libelle, $aide])
                    @php $apercu = $etablissement->image($nom); @endphp
                    <div>
                        <label for="{{ $nom }}" class="block mb-1 text-sm font-semibold text-gray-700">{{ $libelle }}</label>
                        <div class="h-32 flex items-center justify-center bg-white border border-gray-300 rounded-lg p-2">
                            @if($apercu)
                                <img src="{{ $apercu }}" alt="{{ $libelle }} actuel" style="max-height:100%; max-width:100%;">
                            @else
                                <span class="text-sm text-gray-600">Aucune image</span>
                            @endif
                        </div>
                        <input id="{{ $nom }}" name="{{ $nom }}" type="file" accept="image/png,image/jpeg" class="mt-2 block w-full text-xs text-gray-700">
                        <p class="mt-1 text-xs text-gray-600">{{ $aide }}</p>
                        @if($apercu)
                            <label class="mt-2 flex items-center gap-2 text-sm text-gray-700">
                                <input type="checkbox" name="retirer_{{ $nom }}" value="1" class="rounded border-gray-300"> Retirer cette image
                            </label>
                        @endif
                        @error($nom)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>
        </div>

        <div class="px-5 sm:px-6 py-4 border-t border-gray-200 flex justify-end">
            <button class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">Enregistrer</button>
        </div>
    </form>

    @php
        $champ = 'w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-900 bg-white disabled:bg-gray-100';
        $fige = !$etablissement->periodesModifiables();
    @endphp
    <form method="POST" action="{{ route('admin.etablissement.reglages') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm" id="reglages">
        @csrf
        @method('PUT')
        <div class="p-5 sm:p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
            <h2 class="sm:col-span-2 text-base font-bold text-gray-900">Réglages</h2>
            <div>
                <label for="systeme_periodes" class="block mb-1 text-sm font-semibold text-gray-700">Découpage de l'année</label>
                @if($fige)<input type="hidden" name="systeme_periodes" value="{{ $etablissement->systeme_periodes }}">@endif
                <select id="systeme_periodes" @if(!$fige) name="systeme_periodes" @endif @disabled($fige) class="{{ $champ }}">
                    <option value="trimestre" @selected(old('systeme_periodes', $etablissement->systeme_periodes) === 'trimestre')>3 trimestres</option>
                    <option value="semestre" @selected(old('systeme_periodes', $etablissement->systeme_periodes) === 'semestre')>2 semestres</option>
                </select>
                @if($fige)<p class="mt-1 text-xs text-gray-600">Modifiable à la prochaine année scolaire : des évaluations existent déjà.</p>@endif
                @error('systeme_periodes', 'reglages')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="note_max" class="block mb-1 text-sm font-semibold text-gray-700">Note maximale</label>
                <select id="note_max" name="note_max" class="{{ $champ }}">
                    @foreach(\App\Models\Etablissement::NOTES_MAX as $n)
                        <option value="{{ $n }}" @selected((int) old('note_max', $etablissement->note_max) === $n)>{{ $n }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-gray-600">Utilisée sur les bulletins, certificats et relevés, et proposée pour les nouvelles évaluations. Les écrans de suivi et l'application mobile restent sur 20.</p>
                @error('note_max', 'reglages')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="seuil_passage" class="block mb-1 text-sm font-semibold text-gray-700">Moyenne de passage</label>
                <input id="seuil_passage" name="seuil_passage" type="number" step="0.01" min="0.01" required value="{{ old('seuil_passage', $etablissement->seuil_passage) }}" class="{{ $champ }}">
                <p class="mt-1 text-xs text-gray-600">Sur la note maximale choisie. Elle décide du certificat de réussite et du taux de réussite.</p>
                @error('seuil_passage', 'reglages')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="monnaie" class="block mb-1 text-sm font-semibold text-gray-700">Monnaie</label>
                <input id="monnaie" name="monnaie" required maxlength="10" value="{{ old('monnaie', $etablissement->monnaie) }}" class="{{ $champ }}">
                @error('monnaie', 'reglages')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="prefixe_matricule" class="block mb-1 text-sm font-semibold text-gray-700">Préfixe des matricules</label>
                <input id="prefixe_matricule" name="prefixe_matricule" required maxlength="10" value="{{ old('prefixe_matricule', $etablissement->prefixe_matricule) }}" class="{{ $champ }} uppercase font-mono">
                <p class="mt-1 text-xs text-gray-600">Un changement ne concerne que les prochains matricules.</p>
                @error('prefixe_matricule', 'reglages')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="px-5 sm:px-6 py-4 border-t border-gray-200 flex justify-end">
            <button class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">Enregistrer les réglages</button>
        </div>
    </form>

    @php $abonnement = app(\App\Services\AbonnementService::class)->situation($etablissement->id); @endphp
    @if($abonnement['etat'] !== 'libre')
        <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 sm:p-6 space-y-2 text-sm text-gray-800">
            <h2 class="text-base font-bold text-gray-900">Abonnement GEST'PARC</h2>
            <p class="flex flex-wrap items-center gap-2"><strong>{{ $abonnement['formule'] }}</strong> @include('plateforme._abonnement-etat', ['s' => $abonnement])</p>
            @if($abonnement['max_eleves'])<p>{{ $abonnement['max_eleves'] }} élèves inscrits au maximum.</p>@endif
        </section>
    @endif

    <section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 sm:p-6">
        <h2 class="text-base font-bold text-gray-900">Aperçu sur un document</h2>
        <p class="mt-1 text-sm text-gray-600">D'après les informations enregistrées.</p>
        <div class="mt-4 overflow-x-auto">
            <div style="min-width:560px; background:#fff; color:#111; border:1px solid #d1d5db; padding:20px; font-size:11px;">
                @include('documents.entete-officiel', ['ecole' => $etablissement])
                <div style="height:40px;"></div>
                <div style="width:45%; margin-left:auto; text-align:center;">
                    <strong>{{ $etablissement->responsable_libelle }}</strong>
                    @include('documents.signature', ['ecole' => $etablissement])
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
