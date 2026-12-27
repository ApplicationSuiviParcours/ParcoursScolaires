@extends('layouts.app')

@section('title', $etablissement->exists ? 'Modifier l\'établissement' : 'Nouvel établissement')

@php
    $champ = 'w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-900 bg-white';
@endphp

@section('content')
<div class="max-w-4xl mx-auto">
    <form method="POST" action="{{ $etablissement->exists ? route('plateforme.etablissements.update', $etablissement) : route('plateforme.etablissements.store') }}" class="bg-white rounded-xl border border-gray-200 shadow-sm">
        @csrf
        @if($etablissement->exists) @method('PUT') @endif

        <div class="p-5 sm:p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
            @include('etablissement._champs')

            <div>
                <label for="prefixe_matricule" class="block mb-1 text-sm font-semibold text-gray-700">Préfixe des matricules <span class="text-red-600">*</span></label>
                <input id="prefixe_matricule" name="prefixe_matricule" value="{{ old('prefixe_matricule', $etablissement->prefixe_matricule) }}" required maxlength="10" class="{{ $champ }} uppercase font-mono">
                <p class="mt-1 text-xs text-gray-600">2 à 10 lettres ou chiffres. Exemple : CSM donne CSM-{{ date('Y') }}B0001.@if($etablissement->exists) Un changement ne concerne que les prochains matricules.@endif</p>
                @error('prefixe_matricule')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="px-5 sm:px-6 py-4 border-t border-gray-200 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
            <a href="{{ $etablissement->exists ? route('plateforme.etablissements.show', $etablissement) : route('plateforme.etablissements.index') }}" class="px-5 py-2.5 text-center text-sm font-semibold text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50">Annuler</a>
            <button class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">Enregistrer</button>
        </div>
    </form>
</div>
@endsection
