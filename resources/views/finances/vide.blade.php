@extends('layouts.app')
@section('title', 'Finances')
@section('content')
<div class="{{ \App\Support\Ui::CARTE }}">
    <x-ui.vide titre="Aucune année scolaire" texte="Les frais et les paiements sont rattachés à une année scolaire : l'administration doit d'abord en créer une.">
        @if(auth()->user()->isAdmin())<x-ui.bouton icone="plus" :href="route('admin.annee_scolaires.create')">Créer une année scolaire</x-ui.bouton>@endif
    </x-ui.vide>
</div>
@endsection
