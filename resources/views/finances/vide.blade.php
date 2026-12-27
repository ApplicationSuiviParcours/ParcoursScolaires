@extends('layouts.app')
@section('title', 'Finances')
@section('content')
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
        <h2 class="text-lg font-bold text-gray-900">Aucune année scolaire</h2>
        <p class="mt-2 text-sm text-gray-700">Les frais et les paiements sont rattachés à une année scolaire. L'administrateur de l'école doit d'abord en créer une.</p>
        @if(auth()->user()->isAdmin())<a href="{{ route('admin.annee_scolaires.create') }}" class="inline-block mt-4 inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-primary-500 dark:hover:bg-primary-400">Créer une année scolaire</a>@endif
    </div>
</div>
@endsection
