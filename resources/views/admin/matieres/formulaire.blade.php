@extends('layouts.app')

@php
    use App\Support\Ui;
    $modification = $matiere->exists;
    $valeur = fn (string $champ) => old($champ, $matiere->{$champ});
    $liens = array_filter([
        'évaluation(s)' => $stats['total_evaluations'] ?? 0, 'absence(s)' => $stats['total_absences'] ?? 0, 'classe(s)' => $stats['total_classes'] ?? 0,
        'enseignant(s)' => $stats['total_enseignants'] ?? 0, 'créneau(x)' => $stats['total_heures_cours'] ?? 0,
    ]);
@endphp

@section('title', $modification ? 'Modifier ' . $matiere->nom : 'Nouvelle matière')
@section('sous-titre', 'Le coefficient sert par défaut ; il peut être ajusté classe par classe dans « Matières par classe ».')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="$modification ? route('admin.matieres.show', $matiere) : route('admin.matieres.index')">Retour</x-ui.bouton>
@endsection

@section('content')
<div class="space-y-8">
<form method="POST" action="{{ $modification ? route('admin.matieres.update', $matiere) : route('admin.matieres.store') }}" class="space-y-8">
    @csrf
    @if($modification) @method('PUT') @endif

    <x-ui.section titre="La matière" description="Le nom tel qu'il apparaît sur les bulletins.">
        <x-ui.champ label="Nom" nom="nom" requis>
            <input id="nom" name="nom" value="{{ $valeur('nom') }}" required maxlength="255" placeholder="Ex. : Mathématiques" class="{{ Ui::CHAMP }}">
        </x-ui.champ>
        <x-ui.champ label="Coefficient" nom="coefficient" requis aide="De 1 à 10.">
            <input id="coefficient" type="number" name="coefficient" value="{{ $valeur('coefficient') ?? 1 }}" required min="1" max="10" class="{{ Ui::CHAMP }}">
        </x-ui.champ>
        @if($modification)
            <x-ui.champ label="Code" nom="code" requis aide="Lettres majuscules et chiffres, sans espace.">
                <input id="code" name="code" value="{{ $valeur('code') }}" required maxlength="50" pattern="[A-Z0-9]+" oninput="this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '')" class="{{ Ui::CHAMP }} font-mono uppercase">
            </x-ui.champ>
        @else
            <x-ui.champ label="Code" nom="code">
                <p class="rounded-lg border border-dashed border-gray-300 px-3 py-2 text-sm text-gray-500 dark:border-white/15">Créé à partir du nom</p>
            </x-ui.champ>
        @endif
        <x-ui.champ label="Description" nom="description" class="sm:col-span-full" aide="Facultatif.">
            <textarea id="description" name="description" rows="3" maxlength="1000" class="{{ Ui::CHAMP }}">{{ $valeur('description') }}</textarea>
        </x-ui.champ>
    </x-ui.section>

    <x-ui.pied-formulaire :annuler="$modification ? route('admin.matieres.show', $matiere) : route('admin.matieres.index')">
        {{ $modification ? 'Enregistrer' : 'Créer la matière' }}
    </x-ui.pied-formulaire>
</form>

@if($modification)
    <x-ui.section titre="Supprimer" description="Une matière déjà utilisée ne peut pas être supprimée, pour ne pas perdre de notes." :colonnes="1">
        @if($liens)
            <p class="text-sm text-gray-600 dark:text-gray-400">Utilisée par : {{ collect($liens)->map(fn ($n, $l) => "$n $l")->implode(', ') }}.</p>
        @else
            <form method="POST" action="{{ route('admin.matieres.destroy', $matiere) }}" onsubmit="return confirm('Supprimer définitivement {{ e(addslashes($matiere->nom)) }} ?')">
                @csrf @method('DELETE')
                <x-ui.bouton genre="danger" taille="petit" type="submit">Supprimer la matière</x-ui.bouton>
            </form>
        @endif
    </x-ui.section>
@endif
</div>
@endsection
