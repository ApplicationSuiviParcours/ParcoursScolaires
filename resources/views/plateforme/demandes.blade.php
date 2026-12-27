@extends('layouts.app')
@section('title', 'Demandes de démo')
@section('sous-titre', 'Écoles qui ont demandé une démonstration depuis le site.')
@section('content')
<div class="space-y-4">
    <nav class="flex gap-2" aria-label="Filtre">
        <a href="{{ route('plateforme.demandes') }}" @if($vue === 'a-traiter') aria-current="page" @endif
           class="{{ \App\Support\Ui::bouton($vue === 'a-traiter' ? 'principal' : 'secondaire') }}">À traiter ({{ $aTraiter }})</a>
        <a href="{{ route('plateforme.demandes', ['vue' => 'traitees']) }}" @if($vue === 'traitees') aria-current="page" @endif
           class="{{ \App\Support\Ui::bouton($vue === 'traitees' ? 'principal' : 'secondaire') }}">Traitées</a>
    </nav>

    <x-ui.carte :serre="true">
        @forelse($demandes as $d)
            <article class="flex flex-col gap-4 border-b border-gray-100 p-5 last:border-0 dark:border-white/10 lg:flex-row lg:items-start lg:justify-between">
                <div class="min-w-0 space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-semibold text-gray-900 dark:text-gray-100">{{ $d->ecole }}</h2>
                        @if($d->effectif_libelle)<x-ui.badge>{{ $d->effectif_libelle }}</x-ui.badge>@endif
                    </div>
                    <p class="text-sm text-gray-600 dark:text-gray-300">
                        {{ $d->nom }}@if($d->fonction) · {{ $d->fonction }}@endif · {{ collect([$d->ville, $d->pays])->filter()->implode(', ') }}
                    </p>
                    <p class="text-sm">
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $d->telephone) }}" class="text-primary-700 hover:underline dark:text-primary-300">{{ $d->telephone }}</a>
                        @if($d->email) · <a href="mailto:{{ $d->email }}" class="text-primary-700 hover:underline dark:text-primary-300">{{ $d->email }}</a>@endif
                    </p>
                    @if($d->message)<p class="whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">{{ $d->message }}</p>@endif
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Reçue le {{ $d->created_at->format('d/m/Y à H:i') }}@if($d->traitee_le) · traitée le {{ $d->traitee_le->format('d/m/Y') }}@endif
                    </p>
                </div>
                <form method="POST" action="{{ route('plateforme.demandes.basculer', $d) }}" class="flex-shrink-0">
                    @csrf @method('PATCH')
                    <button class="{{ \App\Support\Ui::bouton($d->traitee_le ? 'secondaire' : 'principal') }}">{{ $d->traitee_le ? 'Remettre à traiter' : 'Marquer comme traitée' }}</button>
                </form>
            </article>
        @empty
            <x-ui.vide :titre="$vue === 'traitees' ? 'Aucune demande traitée' : 'Aucune demande à traiter'" texte="Les demandes envoyées depuis la page « Demander une démo » du site apparaissent ici." />
        @endforelse
    </x-ui.carte>

    {{ $demandes->links() }}
</div>
@endsection
