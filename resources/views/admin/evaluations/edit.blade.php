@extends('layouts.app')

@section('title', 'Modifier l\'évaluation')
@section('sous-titre', $evaluation->nom)
@section('actions')
    <x-ui.bouton genre="secondaire" icone="retour" :href="route('admin.evaluations.show', $evaluation)">Retour à la fiche</x-ui.bouton>
@endsection

@php
    $champ = \App\Support\Ui::CHAMP;
    $erreur = fn ($nom) => $errors->has($nom) ? ' border-red-400 focus:border-red-500 focus:ring-red-500' : '';
    $etiquette = 'mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200';
@endphp

@section('content')
<div class="mx-auto max-w-3xl">
    @if($errors->any())
        <x-ui.alerte type="erreur" titre="Le formulaire contient des erreurs" class="mb-4">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </x-ui.alerte>
    @endif

    <x-ui.carte titre="Informations de l'évaluation" sous-titre="Les champs marqués * sont obligatoires">
        <form method="POST" action="{{ route('admin.evaluations.update', $evaluation) }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="classe_id" class="{{ $etiquette }}">Classe <span class="text-red-500">*</span></label>
                    <select id="classe_id" name="classe_id" required class="{{ $champ . $erreur('classe_id') }}">
                        <option value="">Sélectionner une classe</option>
                        @foreach($classes as $classe)
                            <option value="{{ $classe->id }}" @selected(old('classe_id', $evaluation->classe_id) == $classe->id)>{{ $classe->nom_complet }}</option>
                        @endforeach
                    </select>
                    @error('classe_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="matiere_id" class="{{ $etiquette }}">Matière <span class="text-red-500">*</span></label>
                    <select id="matiere_id" name="matiere_id" required class="{{ $champ . $erreur('matiere_id') }}">
                        <option value="">Sélectionner une matière</option>
                        @foreach($matieres as $matiere)
                            <option value="{{ $matiere->id }}" @selected(old('matiere_id', $evaluation->matiere_id) == $matiere->id)>{{ $matiere->nom }}</option>
                        @endforeach
                    </select>
                    @error('matiere_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="annee_scolaire_id" class="{{ $etiquette }}">Année scolaire <span class="text-red-500">*</span></label>
                    <select id="annee_scolaire_id" name="annee_scolaire_id" required class="{{ $champ . $erreur('annee_scolaire_id') }}">
                        <option value="">Sélectionner une année scolaire</option>
                        @foreach($anneeScolaires as $annee)
                            <option value="{{ $annee->id }}" @selected(old('annee_scolaire_id', $evaluation->annee_scolaire_id) == $annee->id)>{{ $annee->nom }}</option>
                        @endforeach
                    </select>
                    @error('annee_scolaire_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="type" class="{{ $etiquette }}">Type <span class="text-red-500">*</span></label>
                    <select id="type" name="type" required class="{{ $champ . $erreur('type') }}">
                        <option value="">Sélectionner un type</option>
                        @foreach(App\Models\Evaluation::getTypesForAdmin() as $key => $label)
                            <option value="{{ $key }}" @selected(\Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii(old('type', $evaluation->type))) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('type')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="nom" class="{{ $etiquette }}">Nom de l'évaluation <span class="text-red-500">*</span></label>
                    <input type="text" id="nom" name="nom" value="{{ old('nom', $evaluation->nom) }}" required class="{{ $champ . $erreur('nom') }}">
                    @error('nom')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="date_evaluation" class="{{ $etiquette }}">Date de l'évaluation <span class="text-red-500">*</span></label>
                    <input type="date" id="date_evaluation" name="date_evaluation" required
                           value="{{ old('date_evaluation', $evaluation->date_evaluation->format('Y-m-d')) }}" class="{{ $champ . $erreur('date_evaluation') }}">
                    @error('date_evaluation')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="coefficient" class="{{ $etiquette }}">Coefficient <span class="text-red-500">*</span></label>
                    <input type="number" id="coefficient" name="coefficient" min="1" step="0.5" required
                           value="{{ old('coefficient', $evaluation->coefficient) }}" class="{{ $champ . $erreur('coefficient') }}">
                    @error('coefficient')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="bareme" class="{{ $etiquette }}">Barème <span class="text-red-500">*</span></label>
                    <input type="number" id="bareme" name="bareme" min="0" step="0.5" required
                           value="{{ old('bareme', $evaluation->bareme) }}" class="{{ $champ . $erreur('bareme') }}">
                    @error('bareme')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="periode" class="{{ $etiquette }}">Période</label>
                    <select id="periode" name="periode" class="{{ $champ . $erreur('periode') }}">
                        <option value="">Sélectionner une période</option>
                        @foreach(\App\Models\Etablissement::courant()->periodes() as $p)
                            <option value="{{ $p }}" @selected(old('periode', $evaluation->periode) == $p)>{{ $p }}</option>
                        @endforeach
                    </select>
                    @error('periode')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="description" class="{{ $etiquette }}">Description</label>
                <textarea id="description" name="description" rows="3" class="{{ $champ . $erreur('description') }}">{{ old('description', $evaluation->description) }}</textarea>
                @error('description')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-gray-100 pt-5 dark:border-white/10 sm:flex-row sm:justify-end">
                <x-ui.bouton genre="secondaire" :href="route('admin.evaluations.index')">Annuler</x-ui.bouton>
                <x-ui.bouton type="submit">Enregistrer les modifications</x-ui.bouton>
            </div>
        </form>
    </x-ui.carte>
</div>
@endsection
