@extends('layouts.app')

@php $i = $inscription; $e = $i->eleve; @endphp

@section('title', 'Inscription de ' . ($e ? $e->prenom . ' ' . $e->nom : 'l\'élève'))
@section('sous-titre', collect([$i->classe?->nom, $i->anneeScolaire?->nom])->filter()->implode(' · '))
@section('actions')
    <x-ui.bouton genre="secondaire" :href="route('admin.inscriptions.index')">Toutes les inscriptions</x-ui.bouton>
    <x-ui.bouton :href="route('admin.inscriptions.edit', $i)">Modifier</x-ui.bouton>
@endsection

@section('content')
<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <x-ui.carte titre="Inscription" class="lg:col-span-2">
        <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-ui.info libelle="Classe">@if($i->classe)<a href="{{ route('admin.classes.show', $i->classe) }}" class="text-primary-700 hover:underline dark:text-primary-300">{{ $i->classe->nom }}</a>@endif</x-ui.info>
            <x-ui.info libelle="Année scolaire" :valeur="$i->anneeScolaire?->nom" />
            <x-ui.info libelle="Date d'inscription" :valeur="$i->date_inscription?->format('d/m/Y')" />
            <x-ui.info libelle="Statut">@if($i->estActive())<x-ui.badge couleur="vert">Active</x-ui.badge>@else<x-ui.badge>Close</x-ui.badge>@endif</x-ui.info>
            <x-ui.info libelle="Redoublant" :valeur="$i->est_redoublant ? 'Oui' : 'Non'" />
            <x-ui.info libelle="Décision de fin d'année" :valeur="$i->decision_libelle" />
            <x-ui.info libelle="Observation" :valeur="$i->observation" class="sm:col-span-2" />
        </dl>
        <div class="mt-6 flex flex-wrap gap-2 border-t border-gray-100 pt-5 dark:border-white/10">
            <form method="POST" action="{{ route('admin.inscriptions.toggle-status', $i) }}">
                @csrf @method('PATCH')
                <x-ui.bouton genre="secondaire" taille="petit" type="submit">{{ $i->estActive() ? 'Clore l\'inscription' : 'Réactiver l\'inscription' }}</x-ui.bouton>
            </form>
            <form method="POST" action="{{ route('admin.inscriptions.destroy', $i) }}" onsubmit="return confirm('Supprimer cette inscription ? L\'élève ne sera plus dans cette classe.')">
                @csrf @method('DELETE')
                <x-ui.bouton genre="danger" taille="petit" type="submit">Supprimer</x-ui.bouton>
            </form>
        </div>
    </x-ui.carte>

    <x-ui.carte titre="Élève">
        @if($e)
            <a href="{{ route('admin.eleves.show', $e) }}" class="flex items-center gap-3 rounded-lg p-1 hover:bg-gray-50 dark:hover:bg-white/5">
                @if($e->photo)<img src="{{ Storage::url($e->photo) }}" alt="" class="h-12 w-12 rounded-full object-cover">
                @else<span class="flex h-12 w-12 items-center justify-center rounded-full bg-primary-600 font-semibold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($e->prenom, 0, 1) . mb_substr($e->nom, 0, 1)) }}</span>@endif
                <span><span class="block font-medium text-gray-900 dark:text-white">{{ $e->prenom }} {{ $e->nom }}</span><span class="text-sm text-gray-500">{{ $e->matricule }}</span></span>
            </a>
            <dl class="mt-5 space-y-4 border-t border-gray-100 pt-5 dark:border-white/10">
                <x-ui.info libelle="Naissance" :valeur="$e->date_naissance ? \Illuminate\Support\Carbon::parse($e->date_naissance)->format('d/m/Y') : null" />
                <x-ui.info libelle="Parents">
                    @forelse($e->parents as $p)<a href="{{ route('admin.parents.show', $p) }}" class="block text-primary-700 hover:underline dark:text-primary-300">{{ $p->prenom }} {{ $p->nom }}</a>@empty<span class="text-gray-400">Aucun</span>@endforelse
                </x-ui.info>
            </dl>
        @else
            <p class="text-sm text-gray-500">L'élève de cette inscription a été supprimé.</p>
        @endif
    </x-ui.carte>
</div>
@endsection
