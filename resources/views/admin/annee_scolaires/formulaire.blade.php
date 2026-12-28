@extends('layouts.app')

@php
    use App\Support\Ui;
    $annee = $anneeScolaire;
    $modification = $annee->exists;
    $date = fn (string $champ) => old($champ, $annee->{$champ}?->toDateString());
@endphp

@section('title', $modification ? 'Modifier l\'année ' . $annee->nom : 'Nouvelle année scolaire')
@section('sous-titre', 'Les dates servent à l\'appel, aux absences et aux statistiques mois par mois.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="$modification ? route('admin.annee_scolaires.show', $annee) : route('admin.annee_scolaires.index')">Retour</x-ui.bouton>
@endsection

@section('content')
<form method="POST" action="{{ $modification ? route('admin.annee_scolaires.update', $annee) : route('admin.annee_scolaires.store') }}" class="space-y-8">
    @csrf
    @if($modification) @method('PUT') @endif

    <x-ui.section titre="L'année" description="Par exemple « 2026-2027 », de la rentrée à la fin des cours.">
        <x-ui.champ label="Nom" nom="nom" requis class="sm:col-span-full">
            <input id="nom" name="nom" value="{{ old('nom', $annee->nom) }}" required maxlength="255" placeholder="2026-2027" class="{{ Ui::CHAMP }}">
        </x-ui.champ>
        <x-ui.champ label="Rentrée" nom="date_debut" requis>
            <input id="date_debut" type="date" name="date_debut" value="{{ $date('date_debut') }}" required class="{{ Ui::CHAMP }}">
        </x-ui.champ>
        <x-ui.champ label="Fin des cours" nom="date_fin" requis>
            <input id="date_fin" type="date" name="date_fin" value="{{ $date('date_fin') }}" required class="{{ Ui::CHAMP }}">
        </x-ui.champ>
    </x-ui.section>

    <x-ui.section titre="Activation" description="L'année active est celle des inscriptions, de l'appel et des notes. En activer une désactive l'autre." :colonnes="1">
        @if($modification && $annee->active)
            <input type="hidden" name="active" value="1">
            <p class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"><x-ui.badge couleur="vert">Active</x-ui.badge> C'est l'année en cours. Pour la désactiver, activez-en une autre.</p>
        @else
            <x-ui.interrupteur nom="active" :valeur="false" label="Faire de cette année l'année en cours" aide="Les réinscriptions prévues pour cette année seront appliquées." />
        @endif
    </x-ui.section>

    <x-ui.pied-formulaire :annuler="$modification ? route('admin.annee_scolaires.show', $annee) : route('admin.annee_scolaires.index')">
        {{ $modification ? 'Enregistrer' : 'Créer l\'année' }}
    </x-ui.pied-formulaire>
</form>
@endsection
