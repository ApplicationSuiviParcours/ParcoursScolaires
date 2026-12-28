@extends('layouts.app')

@php use App\Support\Ui; $cm = $classeMatiere; @endphp

@section('title', 'Coefficient de ' . ($cm->matiere?->nom ?? 'la matière'))
@section('sous-titre', 'Classe ' . ($cm->classe?->nom ?? ''))
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.classe_matieres.manage', ['classe_id' => $cm->classe_id])">Retour</x-ui.bouton>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.classe_matieres.update', $cm) }}" class="space-y-8">
    @csrf @method('PUT')
    <x-ui.section titre="Rattachement" description="Changer la classe ou la matière déplace ce rattachement ; les deux ne peuvent pas être en double.">
        <x-ui.champ label="Classe" nom="classe_id" requis>
            <select id="classe_id" name="classe_id" required class="{{ Ui::CHAMP }}">
                @foreach($classes as $c)<option value="{{ $c->id }}" @selected(old('classe_id', $cm->classe_id) == $c->id)>{{ $c->nom }}</option>@endforeach
            </select>
        </x-ui.champ>
        <x-ui.champ label="Matière" nom="matiere_id" requis>
            <select id="matiere_id" name="matiere_id" required class="{{ Ui::CHAMP }}">
                @foreach($matieres as $m)<option value="{{ $m->id }}" @selected(old('matiere_id', $cm->matiere_id) == $m->id)>{{ $m->nom }}</option>@endforeach
            </select>
        </x-ui.champ>
        <x-ui.champ label="Coefficient" nom="coefficient" requis aide="De 0,5 à 10.">
            <input id="coefficient" type="number" name="coefficient" value="{{ old('coefficient', (float) $cm->coefficient) }}" required min="0.5" max="10" step="0.5" class="{{ Ui::CHAMP }}">
        </x-ui.champ>
    </x-ui.section>
    <x-ui.pied-formulaire :annuler="route('admin.classe_matieres.manage', ['classe_id' => $cm->classe_id])">Enregistrer</x-ui.pied-formulaire>
</form>
@endsection
