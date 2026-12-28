@extends('layouts.site')
@section('titre', __('Vérification d\'un reçu de paiement'))
@section('description', __('Vérification d\'un reçu de paiement GEST\'PARC.'))

@push('tete')<meta name="robots" content="noindex">@endpush

@php
    $etats = [
        'valable' => ['coche-rond', 'text-green-600 dark:text-green-400', __('Reçu authentique'), __('Ce paiement est bien enregistré par l\'école.')],
        'annule' => ['croix-rond', 'text-red-600 dark:text-red-400', __('Reçu annulé'), __('Ce paiement a été enregistré, puis annulé par l\'école : ce reçu n\'est plus valable.')],
        'invalide' => ['croix-rond', 'text-red-600 dark:text-red-400', __('Reçu non reconnu'), __('Ce reçu ne correspond à aucun paiement enregistré. Il a peut-être été modifié.')],
    ];
    [$icone, $ton, $titre, $texte] = $etats[$resultat['etat']];
    $p = $resultat['paiement'] ?? null;
@endphp

@section('contenu')
    <section class="bg-gray-50 pb-24 pt-36 dark:bg-white/[0.02]">
        <div class="mx-auto max-w-md px-4 text-center">
            <x-site.icone :nom="$icone" class="mx-auto h-14 w-14 {{ $ton }}" />
            <h1 class="mt-6 font-display text-3xl font-semibold tracking-tight">{{ $titre }}</h1>
            <p class="mt-3 text-gray-600 dark:text-gray-400">{{ $texte }}</p>

            @if ($p)
                <dl class="mt-10 space-y-3 bg-white px-6 py-6 text-left shadow-[0_30px_60px_-45px_rgb(15_23_42/.35)] dark:bg-gray-900">
                    <div class="flex justify-between gap-4"><dt class="text-gray-500 dark:text-gray-400">{{ __('Reçu') }}</dt><dd class="text-right font-semibold">{{ $p->numero }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-gray-500 dark:text-gray-400">{{ __('Montant') }}</dt><dd class="text-right font-semibold">{{ ($resultat['ecole'] ?? new \App\Models\Etablissement(['monnaie' => 'FCFA']))->montant($p->montant) }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-gray-500 dark:text-gray-400">{{ __('Date du paiement') }}</dt><dd class="text-right font-semibold">{{ $p->date_paiement->format('d/m/Y') }}</dd></div>
                    @if ($resultat['eleve'])<div class="flex justify-between gap-4"><dt class="text-gray-500 dark:text-gray-400">{{ __('Élève') }}</dt><dd class="text-right font-semibold">{{ $resultat['eleve']->prenom }} {{ \Illuminate\Support\Str::upper($resultat['eleve']->nom) }}</dd></div>@endif
                    <div class="flex justify-between gap-4"><dt class="text-gray-500 dark:text-gray-400">{{ __('École') }}</dt><dd class="text-right font-semibold">{{ $resultat['ecole']?->nom }}</dd></div>
                    @if ($resultat['etat'] === 'annule')<div class="flex justify-between gap-4"><dt class="text-gray-500 dark:text-gray-400">{{ __('Annulé le') }}</dt><dd class="text-right font-semibold text-red-700 dark:text-red-400">{{ $p->annule_le?->format('d/m/Y') }}</dd></div>@endif
                </dl>
            @endif

            <p class="mt-10 text-xs text-gray-500 dark:text-gray-400">{{ __('Vérifié le :date', ['date' => now()->format('d/m/Y à H:i')]) }}</p>
        </div>
    </section>
@endsection
