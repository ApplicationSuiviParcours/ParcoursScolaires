@extends('layouts.app')

@section('title', 'Bienvenue')

@section('content')
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-3xl mx-auto">
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
        <h2 class="text-lg font-bold text-gray-900">{{ $user->name }}</h2>
        <p class="mt-2 text-sm text-gray-700">Aucun rôle n'est attribué à votre compte. Contactez l'administration de votre établissement.</p>
    </div>
</div>
@endsection
