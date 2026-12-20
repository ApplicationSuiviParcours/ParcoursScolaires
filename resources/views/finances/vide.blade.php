@extends('layouts.app')
@section('title', 'Finances')
@section('content')
<div class="py-6 px-4 sm:px-6 lg:px-8 max-w-3xl mx-auto">
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
        <h2 class="text-lg font-bold text-gray-900">Aucune année scolaire</h2>
        <p class="mt-2 text-sm text-gray-700">Les frais et les paiements sont rattachés à une année scolaire. L'administrateur de l'école doit d'abord en créer une.</p>
        @if(auth()->user()->isAdmin())<a href="{{ route('admin.annee_scolaires.create') }}" class="inline-block mt-4 px-4 py-2.5 bg-blue-900 text-white text-sm font-semibold rounded-lg hover:bg-blue-800">Créer une année scolaire</a>@endif
    </div>
</div>
@endsection
