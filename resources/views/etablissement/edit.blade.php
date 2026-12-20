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
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-4xl mx-auto space-y-6">
    @if(session('success'))
        <div class="p-4 text-sm text-green-800 bg-green-50 border border-green-200 rounded-lg">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="p-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg">Rien n'a été enregistré. Corrigez les champs signalés ci-dessous.</div>
    @endif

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
            <button class="px-5 py-2.5 text-sm font-semibold bg-blue-900 text-white rounded-lg hover:bg-blue-800">Enregistrer</button>
        </div>
    </form>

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
