@extends('layouts.app')

@php
    use App\Support\Ui;
    $ev = $evaluation;
    $modification = $ev->exists;
    $retour = $modification ? route('admin.evaluations.show', $ev) : route('admin.evaluations.index');
    $valeur = fn (string $champ) => old($champ, $ev->{$champ});
@endphp

@section('title', $modification ? 'Modifier l\'évaluation' : 'Nouvelle évaluation')
@section('sous-titre', $modification ? $ev->nom . ' · ' . $ev->classe?->nom : 'Elle apparaît chez l\'enseignant de la matière dans la classe, qui saisit ensuite les notes.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="$retour">Retour</x-ui.bouton>
@endsection

@section('content')
<form method="POST" action="{{ $modification ? route('admin.evaluations.update', $ev) : route('admin.evaluations.store') }}" class="space-y-8"
      x-data="{ classe: @js((string) $valeur('classe_id')), matiere: @js((string) $valeur('matiere_id')), affectations: @js($affectations),
                get enseignant() { return this.affectations[this.classe + '-' + this.matiere] } }">
    @csrf
    @if($modification) @method('PUT') @endif

    @if($errors->any())
        <x-ui.alerte type="erreur">Le formulaire contient {{ $errors->count() }} erreur(s) : elles sont indiquées sous les champs concernés.</x-ui.alerte>
    @endif
    @if($modification && $ev->notes()->exists())
        <x-ui.alerte type="attention">Des notes sont déjà saisies : changer le barème change la valeur de ces notes sur 20.</x-ui.alerte>
    @endif

    <x-ui.section titre="Classe et matière">
        <x-ui.champ label="Classe" nom="classe_id" requis>
            <select id="classe_id" name="classe_id" x-model="classe" required class="{{ Ui::CHAMP }}"><option value="">Choisir…</option>
                @foreach($classes as $c)<option value="{{ $c->id }}" @selected($valeur('classe_id') == $c->id)>{{ $c->nom }}</option>@endforeach
            </select>
        </x-ui.champ>
        <x-ui.champ label="Matière" nom="matiere_id" requis>
            <select id="matiere_id" name="matiere_id" x-model="matiere" required class="{{ Ui::CHAMP }}"><option value="">Choisir…</option>
                @foreach($matieres as $m)<option value="{{ $m->id }}" @selected($valeur('matiere_id') == $m->id)>{{ $m->nom }}</option>@endforeach
            </select>
        </x-ui.champ>
        <div class="sm:col-span-full" x-show="classe && matiere" x-cloak>
            <p x-show="enseignant" class="text-sm text-gray-600 dark:text-gray-400">Enseignant : <span class="font-medium text-gray-900 dark:text-white" x-text="enseignant"></span></p>
            <p x-show="! enseignant" class="text-sm text-amber-700 dark:text-amber-400">Aucun enseignant n'est affecté à cette matière dans cette classe : l'évaluation ne sera visible que par l'administration.</p>
        </div>
        <x-ui.champ label="Année scolaire" nom="annee_scolaire_id" requis>
            <select id="annee_scolaire_id" name="annee_scolaire_id" required class="{{ Ui::CHAMP }}">
                @foreach($anneeScolaires as $a)<option value="{{ $a->id }}" @selected($valeur('annee_scolaire_id') == $a->id)>{{ $a->nom }}{{ $a->active ? ' (active)' : '' }}</option>@endforeach
            </select>
        </x-ui.champ>
        <x-ui.champ label="Période" nom="periode" requis>
            <select id="periode" name="periode" required class="{{ Ui::CHAMP }}">
                @foreach($periodes as $p)<option @selected($valeur('periode') === $p)>{{ $p }}</option>@endforeach
            </select>
        </x-ui.champ>
    </x-ui.section>

    <x-ui.section titre="Évaluation" description="Le coefficient compte dans la moyenne de la matière ; le barème est la note maximale.">
        <x-ui.champ label="Nom" nom="nom" requis class="sm:col-span-full"><input id="nom" name="nom" value="{{ $valeur('nom') }}" required maxlength="255" placeholder="Devoir n°1" class="{{ Ui::CHAMP }}"></x-ui.champ>
        <x-ui.champ label="Type" nom="type" requis class="sm:col-span-full">
            <div class="flex flex-wrap gap-2">
                @foreach($types as $code => $libelle)
                    <label class="cursor-pointer rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-700 has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50 has-[:checked]:text-primary-700 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary-500 dark:border-white/15 dark:text-gray-300 dark:has-[:checked]:bg-primary-500/10 dark:has-[:checked]:text-primary-300">
                        <input type="radio" name="type" value="{{ $code }}" required @checked(\App\Models\Evaluation::normaliserType($valeur('type')) === $code) class="sr-only"> {{ $libelle }}
                    </label>
                @endforeach
            </div>
        </x-ui.champ>
        <x-ui.champ label="Date" nom="date_evaluation" requis>
            <input id="date_evaluation" type="date" name="date_evaluation" value="{{ old('date_evaluation', $ev->date_evaluation?->toDateString()) }}" required class="{{ Ui::CHAMP }}">
        </x-ui.champ>
        <div class="grid grid-cols-2 gap-4">
            <x-ui.champ label="Coefficient" nom="coefficient" requis><input id="coefficient" type="number" name="coefficient" value="{{ $valeur('coefficient') + 0 }}" required min="1" max="10" step="0.5" class="{{ Ui::CHAMP }}"></x-ui.champ>
            <x-ui.champ label="Barème" nom="bareme" requis><input id="bareme" type="number" name="bareme" value="{{ $valeur('bareme') + 0 }}" required min="1" max="100" class="{{ Ui::CHAMP }}"></x-ui.champ>
        </div>
        <x-ui.champ label="Description" nom="description" class="sm:col-span-full"><textarea id="description" name="description" rows="3" class="{{ Ui::CHAMP }}">{{ $valeur('description') }}</textarea></x-ui.champ>
    </x-ui.section>

    <x-ui.pied-formulaire :annuler="$retour">{{ $modification ? 'Enregistrer les modifications' : 'Créer l\'évaluation' }}</x-ui.pied-formulaire>
</form>
@endsection
