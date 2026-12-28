@extends('layouts.app')

@php
    use App\Support\Ui;
    $b = $bulletin;
@endphp

@section('title', 'Modifier le bulletin')
@section('sous-titre', ($b->eleve ? $b->eleve->prenom . ' ' . $b->eleve->nom . ' · ' : '') . collect([$b->classe?->nom, $b->periode])->filter()->implode(' · '))
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.bulletins.show', $b)">Retour</x-ui.bouton>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.bulletins.update', $b) }}" class="space-y-8">
    @csrf @method('PUT')
    @if($errors->any())
        <x-ui.alerte type="erreur">Le formulaire contient {{ $errors->count() }} erreur(s) : elles sont indiquées sous les champs concernés.</x-ui.alerte>
    @endif

    <x-ui.section titre="Appréciation" description="Rédigée à la main, elle n'est plus remplacée quand les bulletins sont générés de nouveau." :colonnes="1">
        <x-ui.champ label="Appréciation générale" nom="appreciation_generale">
            <textarea id="appreciation_generale" name="appreciation_generale" rows="4" maxlength="500" class="{{ Ui::CHAMP }}">{{ old('appreciation_generale', $b->appreciation_generale) }}</textarea>
        </x-ui.champ>
    </x-ui.section>

    <x-ui.section titre="Résultats" description="Calculés à la génération. Une correction manuelle sera remplacée si les bulletins de la classe sont générés de nouveau.">
        <x-ui.champ label="Moyenne générale (sur 20)" nom="moyenne_generale" requis>
            <input id="moyenne_generale" type="number" name="moyenne_generale" value="{{ old('moyenne_generale', $b->moyenne_generale + 0) }}" required min="0" max="20" step="0.01" class="{{ Ui::CHAMP }}">
        </x-ui.champ>
        <x-ui.champ label="Rang" nom="rang" :aide="$b->effectif_classe ? 'sur ' . $b->effectif_classe . ' élèves' : null">
            <input id="rang" type="number" name="rang" value="{{ old('rang', $b->rang) }}" min="1" class="{{ Ui::CHAMP }}">
        </x-ui.champ>
        <x-ui.champ label="Période" nom="periode" requis>
            <select id="periode" name="periode" required class="{{ Ui::CHAMP }}">
                @foreach($periodes as $p)<option @selected(old('periode', $b->periode) === $p)>{{ $p }}</option>@endforeach
            </select>
        </x-ui.champ>
        <x-ui.champ label="Date du bulletin" nom="date_bulletin" requis>
            <input id="date_bulletin" type="date" name="date_bulletin" value="{{ old('date_bulletin', $b->date_bulletin ? \Illuminate\Support\Carbon::parse($b->date_bulletin)->toDateString() : '') }}" required class="{{ Ui::CHAMP }}">
        </x-ui.champ>
    </x-ui.section>

    <x-ui.pied-formulaire :annuler="route('admin.bulletins.show', $b)">Enregistrer</x-ui.pied-formulaire>
</form>
@endsection
