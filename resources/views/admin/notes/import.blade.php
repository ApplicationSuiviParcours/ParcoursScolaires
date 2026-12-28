@extends('layouts.app')

@php
    use App\Support\Ui;
    $options = $evaluations->mapWithKeys(fn ($e) => [$e->id => ($e->classe?->nom ?? '?') . ' · ' . ($e->matiere?->nom ?? '?') . ' · ' . $e->nom . ' (' . $e->date_evaluation?->format('d/m/Y') . ', sur ' . (($e->bareme ?: 20) + 0) . ')']);
@endphp

@section('title', 'Importer des notes')
@section('sous-titre', 'Les notes d\'une évaluation, depuis un fichier Excel ou CSV.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.notes.index')">Toutes les notes</x-ui.bouton>
@endsection

@section('content')
<div x-data="{ evaluation: @js((string) old('evaluation_id', request('evaluation_id'))), fichier: '' }" class="space-y-8">
    <x-ui.section titre="1. Télécharger le modèle" description="Un fichier Excel avec la liste des élèves de la classe : il suffit de remplir la colonne « note »." :colonnes="1">
        <form method="GET" action="{{ route('admin.notes.import.modele') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <x-ui.champ label="Évaluation" nom="modele_evaluation" class="flex-1">
                <x-ui.choix nom="evaluation_id" id="modele_evaluation" x-model="evaluation" :options="$options" :valeur="old('evaluation_id', request('evaluation_id'))" requis texte="Chercher une évaluation…" />
            </x-ui.champ>
            <x-ui.bouton genre="secondaire" type="submit">Télécharger le modèle</x-ui.bouton>
        </form>
    </x-ui.section>

    <form method="POST" action="{{ route('admin.notes.import.store') }}" enctype="multipart/form-data" class="space-y-8">
        @csrf
        <input type="hidden" name="evaluation_id" :value="evaluation">

        <x-ui.section titre="2. Envoyer le fichier rempli" description="La première ligne porte les titres : matricule (ou nom et prenom), note, et observation si besoin. Une note vide laisse l'élève sans note." :colonnes="1">
            @error('evaluation_id')<x-ui.alerte type="erreur">Choisissez l'évaluation à l'étape 1.</x-ui.alerte>@enderror
            <p x-show="! evaluation" class="text-sm text-amber-700 dark:text-amber-400">Choisissez d'abord l'évaluation à l'étape 1.</p>
            <x-ui.champ label="Fichier (Excel ou CSV, 2 Mo au plus)" nom="fichier" requis>
                <label for="fichier" class="flex cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-gray-300 px-6 py-8 text-center hover:border-primary-400 dark:border-white/15">
                    <svg class="h-8 w-8 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/></svg>
                    <span class="mt-2 text-sm font-medium text-gray-700 dark:text-gray-300" x-text="fichier || 'Choisir un fichier'"></span>
                    <span class="text-xs text-gray-500">.xlsx, .xls ou .csv</span>
                    <input id="fichier" type="file" name="fichier" accept=".csv,.xlsx,.xls" required class="sr-only" @change="fichier = $event.target.files[0]?.name || ''">
                </label>
            </x-ui.champ>
            <label class="flex items-start gap-3 text-sm">
                <input type="checkbox" name="update_existing" value="1" @checked(old('update_existing')) class="mt-0.5 h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                <span><span class="font-medium text-gray-900 dark:text-white">Remplacer les notes déjà saisies</span><span class="block text-gray-500">Sinon, les notes existantes sont conservées.</span></span>
            </label>
            <details class="text-sm text-gray-600 dark:text-gray-400">
                <summary class="cursor-pointer font-medium text-gray-700 dark:text-gray-300">Exemple de fichier CSV (exemple fictif)</summary>
                <pre class="mt-2 overflow-x-auto rounded-lg bg-gray-50 p-3 text-xs dark:bg-white/5">matricule,note,observation
2026A0001,15.5,Très bon travail
2026A0002,12,
2026A0003,8,Doit fournir plus d'efforts</pre>
            </details>
        </x-ui.section>

        <x-ui.pied-formulaire :annuler="route('admin.notes.index')">Importer</x-ui.pied-formulaire>
    </form>
</div>
@endsection
