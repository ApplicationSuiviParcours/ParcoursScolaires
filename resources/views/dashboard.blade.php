@extends('layouts.app')

@section('title', 'Bienvenue')
@section('sous-titre', $user->name)

@section('content')
<div class="{{ \App\Support\Ui::CARTE }} max-w-2xl">
    <x-ui.vide titre="Aucun rôle attribué" texte="Votre compte n'a encore aucun accès. Contactez l'administration de votre établissement." />
</div>
@endsection
