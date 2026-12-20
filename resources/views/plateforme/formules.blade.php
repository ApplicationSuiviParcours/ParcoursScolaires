@extends('layouts.app')
@section('title', 'Formules')
@php $champ = 'w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-900 bg-white'; @endphp
@section('content')
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-6">
    <p class="text-sm text-gray-700 dark:text-gray-300">Abonnements encaissés en {{ now()->year }} : <strong>{{ \App\Models\Abonnement::prix((int) $recettes) }}</strong></p>
    <section class="bg-white rounded-xl border border-gray-200 shadow-sm">
        @foreach($errors->all() as $m)<p class="px-5 pt-4 text-sm text-red-600">{{ $m }}</p>@endforeach
        <div class="divide-y divide-gray-100">
            @foreach($formules->push(new \App\Models\Formule(['duree_mois' => 12, 'actif' => true])) as $f)
                <form method="POST" action="{{ $f->exists ? route('plateforme.formules.update', $f) : route('plateforme.formules.store') }}" class="p-5 grid grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6 gap-3 items-end">
                    @csrf @if($f->exists) @method('PUT') @endif
                    <label class="col-span-2 lg:col-span-1 text-xs font-semibold text-gray-700">{{ $f->exists ? 'Nom' : 'Nouvelle formule' }}<input name="nom" required maxlength="60" value="{{ $f->nom }}" @unless($f->exists) placeholder="Exemple : Essentielle" @endunless class="mt-1 {{ $champ }}"></label>
                    <label class="text-xs font-semibold text-gray-700">Prix ({{ config('abonnement.monnaie') }})<input name="prix" type="number" min="0" required value="{{ $f->prix }}" class="mt-1 {{ $champ }}"></label>
                    <label class="text-xs font-semibold text-gray-700">Durée (mois)<input name="duree_mois" type="number" min="1" max="60" required value="{{ $f->duree_mois }}" class="mt-1 {{ $champ }}"></label>
                    <label class="text-xs font-semibold text-gray-700">Élèves maximum<input name="max_eleves" type="number" min="1" value="{{ $f->max_eleves }}" placeholder="Sans limite" class="mt-1 {{ $champ }}"></label>
                    <label class="flex items-center gap-2 pb-2.5 text-sm text-gray-800"><input type="hidden" name="actif" value="0"><input type="checkbox" name="actif" value="1" @checked($f->actif) class="rounded border-gray-300"> Proposée</label>
                    <button class="px-4 py-2.5 text-sm font-semibold rounded-lg {{ $f->exists ? 'border border-blue-900 text-blue-900 hover:bg-blue-50' : 'bg-blue-900 text-white hover:bg-blue-800' }}">{{ $f->exists ? 'Enregistrer' : 'Ajouter' }}</button>
                </form>
            @endforeach
        </div>
    </section>
    <p class="text-sm text-gray-700 dark:text-gray-300">Une école sans abonnement n'a aucune limite. À la fin d'un abonnement, tout fonctionne encore {{ config('abonnement.tolerance_jours') }} jours, puis l'école passe en lecture seule jusqu'au renouvellement.</p>
</div>
@endsection
