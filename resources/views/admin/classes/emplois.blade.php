@extends('layouts.app')

@section('title', 'Emploi du temps · ' . $classe->nom)
@section('sous-titre', $emplois->count() . ' créneau(x) par semaine · cliquez sur un créneau pour le modifier.')
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.classes.show', $classe)">La classe</x-ui.bouton>
    <x-ui.bouton icone="plus" :href="route('admin.emploi_du_temps.create', ['classe_id' => $classe->id])">Ajouter un créneau</x-ui.bouton>
@endsection

@section('content')
@if($emplois->isEmpty())
    <x-ui.carte><x-ui.vide titre="Aucun créneau pour cette classe" texte="Ajoutez les cours de la semaine : ils serviront à l'appel des enseignants." /></x-ui.carte>
@else
    <x-ui.semaine :emplois="$emplois" detail="enseignant" modifier />
@endif
@endsection
