@extends('layouts.app')

@section('title', 'Espace comptable')

@section('content')
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-3xl mx-auto">
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
        <h2 class="text-lg font-bold text-gray-900">{{ $etablissement?->nom }}</h2>
        <p class="mt-2 text-sm text-gray-700">Votre compte comptable est prêt. Les frais de scolarité, les paiements et les reçus apparaîtront ici avec le module Paiement.</p>
    </div>
</div>
@endsection
