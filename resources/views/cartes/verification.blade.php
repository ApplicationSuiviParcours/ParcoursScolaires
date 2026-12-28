@extends('layouts.site')
@section('titre', __('Vérification d\'une carte scolaire'))
@section('description', __('Vérification d\'une carte scolaire GEST\'PARC.'))

@push('tete')<meta name="robots" content="noindex">@endpush

@php
    $etats = [
        'valable' => ['coche-rond', 'text-green-600 dark:text-green-400', __('Carte valable'), __('L\'élève est inscrit(e) pour l\'année scolaire en cours.')],
        'expiree' => ['horloge', 'text-amber-600 dark:text-amber-400', __('Carte expirée'), __('Cette carte n\'est plus valable : elle concernait une année scolaire passée.')],
        'perdue' => ['croix-rond', 'text-red-600 dark:text-red-400', __('Carte déclarée perdue'), __('Cette carte a été déclarée perdue ou remplacée par l\'école : elle n\'est plus valable.')],
        'invalide' => ['croix-rond', 'text-red-600 dark:text-red-400', __('Carte non valable'), __('Cette carte ne correspond à aucun élève inscrit. Elle a peut-être été modifiée.')],
    ];
    [$icone, $ton, $titre, $texte] = $etats[$resultat['etat']];
@endphp

@section('contenu')
    <section class="bg-gray-50 pb-24 pt-36 dark:bg-white/[0.02]">
        <div class="mx-auto max-w-md px-4 text-center">
            <x-site.icone :nom="$icone" class="mx-auto h-14 w-14 {{ $ton }}" />
            <h1 class="mt-6 font-display text-3xl font-semibold tracking-tight">{{ $titre }}</h1>
            <p class="mt-3 text-gray-600 dark:text-gray-400">{{ $texte }}</p>

            @if ($resultat['etat'] !== 'invalide')
                <dl class="mt-10 space-y-3 bg-white px-6 py-6 text-left shadow-[0_30px_60px_-45px_rgb(15_23_42/.35)] dark:bg-gray-900">
                    <div class="flex justify-between gap-4"><dt class="text-gray-500 dark:text-gray-400">{{ __('Élève') }}</dt><dd class="text-right font-semibold">{{ $resultat['eleve']->prenom }} {{ \Illuminate\Support\Str::upper($resultat['eleve']->nom) }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-gray-500 dark:text-gray-400">{{ __('Classe') }}</dt><dd class="text-right font-semibold">{{ $resultat['classe'] ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-gray-500 dark:text-gray-400">{{ __('Année scolaire') }}</dt><dd class="text-right font-semibold">{{ $resultat['annee']->nom }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-gray-500 dark:text-gray-400">{{ __('École') }}</dt><dd class="text-right font-semibold">{{ $resultat['ecole']?->nom }}</dd></div>
                </dl>
            @endif

            <p class="mt-10 text-xs text-gray-500 dark:text-gray-400">{{ __('Vérifié le :date', ['date' => now()->format('d/m/Y à H:i')]) }}</p>
        </div>
    </section>
@endsection
