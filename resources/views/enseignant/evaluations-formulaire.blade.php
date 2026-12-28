{{-- Création et modification d'une évaluation : un seul formulaire --}}
@extends('layouts.app')

@php
    use App\Support\Ui;
    $modification = $evaluation->exists;
    $valeur = fn (string $champ) => old($champ, $evaluation->{$champ});
    $nombre = fn ($v) => $v === null || $v === '' ? '' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
@endphp

@section('title', $modification ? 'Modifier l\'évaluation' : 'Nouvelle évaluation')
@section('sous-titre', $modification ? $evaluation->nom : 'Programmez une évaluation ; vous saisirez les notes ensuite.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="$modification ? route('enseignant.evaluations.show', $evaluation) : route('enseignant.evaluations.index')">Retour</x-ui.bouton>
@endsection

@section('content')
<form method="POST" action="{{ $modification ? route('enseignant.evaluations.update', $evaluation) : route('enseignant.evaluations.store') }}" class="max-w-3xl">
    @csrf
    @if($modification) @method('PUT') @endif

    @if($classes->isEmpty())
        <x-ui.alerte type="attention" class="mb-6">Aucune classe ne vous est encore confiée : l'administration doit d'abord vous affecter à vos classes et matières.</x-ui.alerte>
    @endif

    <x-ui.carte titre="L'évaluation">
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-ui.champ label="Nom" nom="nom" requis class="sm:col-span-2">
                <input id="nom" name="nom" value="{{ $valeur('nom') }}" required maxlength="255" placeholder="Ex. : Devoir n° 1" class="{{ Ui::CHAMP }}">
            </x-ui.champ>

            <x-ui.champ label="Classe" nom="classe_id" requis>
                <select id="classe_id" name="classe_id" required class="{{ Ui::CHAMP }}">
                    <option value="">Choisir…</option>
                    @foreach($classes as $classe)<option value="{{ $classe->id }}" @selected($valeur('classe_id') == $classe->id)>{{ $classe->nom }}</option>@endforeach
                </select>
            </x-ui.champ>

            <x-ui.champ label="Matière" nom="matiere_id" requis>
                <select id="matiere_id" name="matiere_id" required class="{{ Ui::CHAMP }}">
                    <option value="">Choisir…</option>
                    @foreach($matieres as $matiere)<option value="{{ $matiere->id }}" @selected($valeur('matiere_id') == $matiere->id)>{{ $matiere->nom }}</option>@endforeach
                </select>
            </x-ui.champ>

            <x-ui.champ label="Type" nom="type" requis>
                <select id="type" name="type" required class="{{ Ui::CHAMP }}">
                    @foreach(\App\Models\Evaluation::getTypesForEnseignant() as $cle => $libelle)<option value="{{ $cle }}" @selected($valeur('type') === $cle)>{{ $libelle }}</option>@endforeach
                </select>
            </x-ui.champ>

            <x-ui.champ label="Période" nom="periode" requis>
                <select id="periode" name="periode" required class="{{ Ui::CHAMP }}">
                    @foreach(\App\Models\Etablissement::courant()->periodes() as $p)<option value="{{ $p }}" @selected($valeur('periode') === $p)>{{ $p }}</option>@endforeach
                </select>
            </x-ui.champ>

            <x-ui.champ label="Date" nom="date_evaluation" requis>
                <input id="date_evaluation" name="date_evaluation" type="date" required class="{{ Ui::CHAMP }}"
                       value="{{ old('date_evaluation', $evaluation->date_evaluation?->format('Y-m-d')) }}">
            </x-ui.champ>

            <div class="grid grid-cols-2 gap-4">
                <x-ui.champ label="Coefficient" nom="coefficient" requis>
                    <input id="coefficient" name="coefficient" type="number" step="0.5" min="0.5" max="10" required value="{{ $nombre($valeur('coefficient')) }}" class="{{ Ui::CHAMP }}">
                </x-ui.champ>
                <x-ui.champ label="Noté sur" nom="bareme" requis>
                    <input id="bareme" name="bareme" type="number" step="0.5" min="1" max="100" required value="{{ $nombre($valeur('bareme')) }}" class="{{ Ui::CHAMP }}">
                </x-ui.champ>
            </div>

            @unless($modification)
                @if($anneeScolaireActive)
                    <input type="hidden" name="annee_scolaire_id" value="{{ $anneeScolaireActive->id }}">
                @else
                    <x-ui.champ label="Année scolaire" nom="annee_scolaire_id" requis class="sm:col-span-2">
                        <select id="annee_scolaire_id" name="annee_scolaire_id" required class="{{ Ui::CHAMP }}">
                            @foreach($anneesScolaires as $annee)<option value="{{ $annee->id }}" @selected(old('annee_scolaire_id') == $annee->id)>{{ $annee->nom }}</option>@endforeach
                        </select>
                    </x-ui.champ>
                @endif
            @endunless

            <x-ui.champ label="Consignes ou description" nom="description" aide="Facultatif." class="sm:col-span-2">
                <textarea id="description" name="description" rows="3" class="{{ Ui::CHAMP }}">{{ $valeur('description') }}</textarea>
            </x-ui.champ>
        </div>
    </x-ui.carte>

    <div class="mt-6 flex flex-wrap justify-end gap-3">
        <x-ui.bouton genre="secondaire" :href="$modification ? route('enseignant.evaluations.show', $evaluation) : route('enseignant.evaluations.index')">Annuler</x-ui.bouton>
        <x-ui.bouton type="submit">{{ $modification ? 'Enregistrer' : 'Créer l\'évaluation' }}</x-ui.bouton>
    </div>
</form>
@endsection
