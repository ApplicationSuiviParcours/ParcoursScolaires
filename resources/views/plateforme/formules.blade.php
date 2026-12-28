@extends('layouts.app')

@php
    use App\Support\Ui;
    $champ = Ui::CHAMP;
@endphp

@section('title', 'Formules')
@section('sous-titre', 'Les abonnements proposés aux écoles. Une école sans abonnement n\'a aucune limite ; à la fin d\'un abonnement, tout fonctionne encore ' . config('abonnement.tolerance_jours') . ' jours, puis l\'école passe en lecture seule jusqu\'au renouvellement.')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-ui.stat accent libelle="Encaissé en {{ now()->year }}" :valeur="\App\Models\Abonnement::prix((int) $recettes)" />
        <x-ui.stat libelle="Formules proposées" :valeur="$formules->where('actif', true)->count()" />
        <x-ui.stat libelle="Formules retirées" :valeur="$formules->where('actif', false)->count()" />
    </div>

    @if($errors->any())<x-ui.alerte type="erreur">{{ $errors->first() }}</x-ui.alerte>@endif

    <x-ui.carte titre="Formules" serre>
        <div class="divide-y divide-gray-100 dark:divide-white/10">
            @foreach($formules->push(new \App\Models\Formule(['duree_mois' => 12, 'actif' => true])) as $f)
                @php $i = $f->id ?? 'nouvelle'; @endphp
                <form method="POST" action="{{ $f->exists ? route('plateforme.formules.update', $f) : route('plateforme.formules.store') }}" class="grid grid-cols-2 items-end gap-3 px-5 py-4 lg:grid-cols-3 2xl:grid-cols-6 {{ $f->exists ? '' : 'bg-gray-50/60 dark:bg-white/[0.02]' }}">
                    @csrf @if($f->exists) @method('PUT') @endif
                    <div class="col-span-2 lg:col-span-1"><label for="nom-{{ $i }}" class="{{ Ui::ETIQUETTE }}">{{ $f->exists ? 'Nom' : 'Nouvelle formule' }}</label><input id="nom-{{ $i }}" name="nom" required maxlength="60" value="{{ $f->nom }}" @unless($f->exists) placeholder="Exemple : Essentielle" @endunless class="{{ $champ }}"></div>
                    <div><label for="prix-{{ $i }}" class="{{ Ui::ETIQUETTE }}">Prix ({{ config('abonnement.monnaie') }})</label><input id="prix-{{ $i }}" name="prix" type="number" min="0" required value="{{ $f->prix }}" class="{{ $champ }}"></div>
                    <div><label for="duree-{{ $i }}" class="{{ Ui::ETIQUETTE }}">Durée (mois)</label><input id="duree-{{ $i }}" name="duree_mois" type="number" min="1" max="60" required value="{{ $f->duree_mois }}" class="{{ $champ }}"></div>
                    <div><label for="max-{{ $i }}" class="{{ Ui::ETIQUETTE }}">Élèves maximum</label><input id="max-{{ $i }}" name="max_eleves" type="number" min="1" value="{{ $f->max_eleves }}" placeholder="Sans limite" class="{{ $champ }}"></div>
                    <label class="flex items-center gap-2 pb-2.5 text-sm text-gray-700 dark:text-gray-300"><input type="hidden" name="actif" value="0"><input type="checkbox" name="actif" value="1" @checked($f->actif) class="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500"> Proposée</label>
                    <x-ui.bouton :genre="$f->exists ? 'secondaire' : 'principal'" type="submit">{{ $f->exists ? 'Enregistrer' : 'Ajouter' }}</x-ui.bouton>
                </form>
            @endforeach
        </div>
    </x-ui.carte>
</div>
@endsection
