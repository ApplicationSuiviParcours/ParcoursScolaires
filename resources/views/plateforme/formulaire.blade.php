@extends('layouts.app')

@section('title', $etablissement->exists ? 'Modifier l\'établissement' : 'Nouvel établissement')

@php
    $champ = 'w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-900 bg-white';
    $champs = [
        ['nom', 'Nom', 'text', true, ''],
        ['sigle', 'Sigle', 'text', false, 'Exemple : CSM'],
        ['ville', 'Ville', 'text', false, ''],
        ['adresse', 'Adresse', 'text', false, ''],
        ['telephone', 'Téléphone', 'tel', false, ''],
        ['email', 'E-mail', 'email', false, ''],
        ['site_web', 'Site web', 'url', false, 'Exemple : https://monecole.com'],
        ['numero_autorisation', 'Numéro d\'autorisation', 'text', false, ''],
    ];
@endphp

@section('content')
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-4xl mx-auto">
    <form method="POST" action="{{ $etablissement->exists ? route('plateforme.etablissements.update', $etablissement) : route('plateforme.etablissements.store') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm">
        @csrf
        @if($etablissement->exists) @method('PUT') @endif

        <div class="p-5 sm:p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
            @foreach($champs as [$nom, $libelle, $type, $requis, $aide])
                <div class="{{ $nom === 'nom' ? 'sm:col-span-2' : '' }}">
                    <label for="{{ $nom }}" class="block mb-1 text-sm font-semibold text-gray-700">{{ $libelle }} @if($requis)<span class="text-red-600">*</span>@endif</label>
                    <input id="{{ $nom }}" name="{{ $nom }}" type="{{ $type }}" value="{{ old($nom, $etablissement->$nom) }}" @required($requis) class="{{ $champ }}">
                    @if($aide)<p class="mt-1 text-xs text-gray-600">{{ $aide }}</p>@endif
                    @error($nom)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            @endforeach

            <div>
                <label for="type" class="block mb-1 text-sm font-semibold text-gray-700">Type <span class="text-red-600">*</span></label>
                <select id="type" name="type" required class="{{ $champ }}">
                    @foreach(\App\Models\Etablissement::TYPES as $valeur => $libelle)
                        <option value="{{ $valeur }}" @selected(old('type', $etablissement->type) === $valeur)>{{ $libelle }}</option>
                    @endforeach
                </select>
                @error('type')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="prefixe_matricule" class="block mb-1 text-sm font-semibold text-gray-700">Préfixe des matricules <span class="text-red-600">*</span></label>
                <input id="prefixe_matricule" name="prefixe_matricule" value="{{ old('prefixe_matricule', $etablissement->prefixe_matricule) }}" required maxlength="10" class="{{ $champ }} uppercase font-mono">
                <p class="mt-1 text-xs text-gray-600">2 à 10 lettres ou chiffres. Exemple : CSM donne CSM-{{ date('Y') }}B0001.@if($etablissement->exists) Un changement ne concerne que les prochains matricules.@endif</p>
                @error('prefixe_matricule')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="px-5 sm:px-6 py-4 border-t border-gray-200 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
            <a href="{{ $etablissement->exists ? route('plateforme.etablissements.show', $etablissement) : route('plateforme.etablissements.index') }}" class="px-5 py-2.5 text-center text-sm font-semibold text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50">Annuler</a>
            <button class="px-5 py-2.5 text-sm font-semibold bg-blue-900 text-white rounded-lg hover:bg-blue-800">Enregistrer</button>
        </div>
    </form>
</div>
@endsection
