@extends('layouts.app')

@php
    use App\Support\Ui;
    $a = $affectation;
    $edition = $a->exists;
    $anneeDefaut = $a->annee_scolaire_id ?? $anneeScolaires->firstWhere('active', true)?->id;
    $retour = $a->enseignant_id ? route('admin.enseignants.show', $a->enseignant_id) : route('admin.enseignant_matiere_classes.index');
@endphp

@section('title', $edition ? 'Modifier l\'affectation' : 'Nouvelle affectation')
@section('sous-titre', 'Un enseignant affecté peut faire l\'appel, créer des évaluations et saisir les notes de sa matière dans la classe.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="$retour">Retour</x-ui.bouton>
@endsection

@section('content')
<form method="POST" action="{{ $edition ? route('admin.enseignant_matiere_classes.update', $a) : route('admin.enseignant_matiere_classes.store') }}" class="space-y-8">
    @csrf @if($edition) @method('PUT') @endif

    <x-ui.section titre="Affectation" description="La même affectation ne peut pas exister deux fois pour une année.">
        <x-ui.champ label="Enseignant" nom="enseignant_id" requis>
            <select id="enseignant_id" name="enseignant_id" required class="{{ Ui::CHAMP }}">
                <option value="">Choisir…</option>
                @foreach($enseignants as $e)<option value="{{ $e->id }}" @selected(old('enseignant_id', $a->enseignant_id) == $e->id)>{{ $e->nom }} {{ $e->prenom }}{{ $e->specialite ? ' · ' . $e->specialite : '' }}{{ $e->statut ? '' : ' (inactif)' }}</option>@endforeach
            </select>
        </x-ui.champ>
        <x-ui.champ label="Année scolaire" nom="annee_scolaire_id" requis>
            <select id="annee_scolaire_id" name="annee_scolaire_id" required class="{{ Ui::CHAMP }}">
                @foreach($anneeScolaires as $an)<option value="{{ $an->id }}" @selected(old('annee_scolaire_id', $anneeDefaut) == $an->id)>{{ $an->nom }}{{ $an->active ? ' (active)' : '' }}</option>@endforeach
            </select>
        </x-ui.champ>
        <x-ui.champ label="Classe" nom="classe_id" requis>
            <select id="classe_id" name="classe_id" required class="{{ Ui::CHAMP }}">
                <option value="">Choisir…</option>
                @foreach($classes as $c)<option value="{{ $c->id }}" @selected(old('classe_id', $a->classe_id) == $c->id)>{{ $c->nom }}</option>@endforeach
            </select>
        </x-ui.champ>
        <x-ui.champ label="Matière" nom="matiere_id" requis>
            <select id="matiere_id" name="matiere_id" required class="{{ Ui::CHAMP }}">
                <option value="">Choisir…</option>
                @foreach($matieres as $m)<option value="{{ $m->id }}" @selected(old('matiere_id', $a->matiere_id) == $m->id)>{{ $m->nom }} ({{ $m->code }})</option>@endforeach
            </select>
        </x-ui.champ>
    </x-ui.section>

    <x-ui.pied-formulaire :annuler="$retour">{{ $edition ? 'Enregistrer' : 'Affecter' }}</x-ui.pied-formulaire>
</form>
@endsection
