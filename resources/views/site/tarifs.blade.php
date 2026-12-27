@extends('layouts.site')
@section('titre', __('Tarifs'))
@section('description', __('Les formules d\'abonnement GEST\'PARC pour les écoles : toutes les fonctionnalités, l\'application mobile et l\'accompagnement à la mise en place.'))

@php
    $inclus = [
        ['notes', __('Tous les modules')],
        ['mobile', __('Application mobile')],
        ['utilisateurs', __('Comptes illimités pour le personnel')],
        ['reglages', __('Aux couleurs de votre école')],
        ['sauvegarde', __('Sauvegarde quotidienne')],
        ['export', __('Exports PDF et Excel')],
        ['parcours', __('Mises à jour comprises')],
        ['message', __('Aide à la mise en place')],
    ];
    $questions = [
        [__('Y a-t-il des frais cachés ?'), __('Non. Le prix de la formule comprend tous les modules, l\'application mobile et les mises à jour.')],
        [__('Que se passe-t-il si notre effectif augmente ?'), __('Vous passez à la formule supérieure au renouvellement. Vos données restent les mêmes.')],
        [__('Que se passe-t-il à la fin de l\'abonnement ?'), __('Rien n\'est effacé. Après une période de grâce de :jours jours, l\'école passe en lecture seule : tout reste consultable et exportable jusqu\'au renouvellement.', ['jours' => config('abonnement.tolerance_jours')])],
        [__('Comment payer l\'abonnement ?'), __('Les modalités de paiement sont précisées avec votre devis, selon votre pays.')],
    ];
@endphp

@section('contenu')
    <x-site.entete-page :titre="__('Un abonnement simple, tout compris.')"
        :texte="__('Toutes les fonctionnalités dans chaque formule. Le prix dépend de l\'effectif.')" />

    <section class="py-20 lg:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if ($formules->isNotEmpty())
                <div data-stagger="120" class="grid border-l border-t border-gray-200 dark:border-white/10 {{ $formules->count() >= 3 ? 'lg:grid-cols-3' : 'md:grid-cols-2' }}">
                    @foreach ($formules as $i => $formule)
                        @php $miseEnAvant = $formules->count() >= 3 && $i === 1; @endphp
                        <div data-reveal class="flex flex-col border-b border-r border-gray-200 p-10 dark:border-white/10 {{ $miseEnAvant ? 'bg-gray-950 text-white dark:bg-white dark:text-gray-950' : '' }}">
                            <h2 class="text-lg font-semibold">{{ $formule->nom }}</h2>
                            <p class="mt-2 text-sm {{ $miseEnAvant ? 'text-white/60 dark:text-gray-500' : 'text-gray-500 dark:text-gray-400' }}">
                                {{ $formule->max_eleves ? __('Jusqu\'à :n élèves', ['n' => number_format($formule->max_eleves, 0, ',', "\u{00A0}")]) : __('Élèves sans limite') }}
                            </p>
                            <p class="mt-10">
                                <span class="font-display text-4xl font-semibold tracking-tight">{{ \App\Models\Abonnement::prix($formule->prix) }}</span>
                                <span class="mt-2 block text-sm {{ $miseEnAvant ? 'text-white/60 dark:text-gray-500' : 'text-gray-500 dark:text-gray-400' }}">/ {{ $formule->duree_mois === 12 ? __('an') : trans_choice(':n mois|:n mois', $formule->duree_mois, ['n' => $formule->duree_mois]) }}</span>
                            </p>
                            <a href="{{ route('site.demo') }}" class="{{ $miseEnAvant ? 'group inline-flex items-center justify-center gap-2 bg-white px-6 py-3.5 text-sm font-semibold text-gray-950 transition hover:bg-primary-200 dark:bg-gray-950 dark:text-white' : \App\Support\Site::BOUTON_CONTOUR }} mt-12 w-full">{{ __('Demander une démo') }}</a>
                        </div>
                    @endforeach
                </div>
            @else
                <div data-reveal class="flex flex-col items-start justify-between gap-8 border border-gray-200 p-10 dark:border-white/10 md:flex-row md:items-center">
                    <div>
                        <h2 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ __('Un tarif adapté à la taille de votre école') }}</h2>
                        <p class="mt-3 text-gray-600 dark:text-gray-300">{{ __('Dites-nous combien d\'élèves vous accueillez : nous vous envoyons un devis clair.') }}</p>
                    </div>
                    <a href="{{ route('site.demo') }}" class="{{ \App\Support\Site::BOUTON }} flex-shrink-0">{{ __('Demander un devis') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
                </div>
            @endif

            <div class="mt-24">
                <x-site.titre-section :titre="__('Compris dans toutes les formules.')" />
                <ul data-reveal="fade" class="mx-auto mt-12 grid max-w-5xl gap-x-10 gap-y-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($inclus as [$icone, $point])
                        <li class="flex items-center gap-3 text-sm font-medium"><x-site.icone :nom="$icone" class="h-5 w-5 flex-shrink-0 text-primary-600 dark:text-primary-400" /><span>{{ $point }}</span></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    <section class="border-t border-gray-100 bg-gray-50 py-20 lg:py-24 dark:border-white/10 dark:bg-white/[0.02]">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <x-site.titre-section :titre="__('Questions sur les tarifs.')" />
            <dl data-stagger="90" class="mt-12 divide-y divide-gray-300 border-y border-gray-300 dark:divide-white/15 dark:border-white/15">
                @foreach ($questions as [$question, $reponse])
                    <div data-reveal class="py-6">
                        <dt class="text-lg font-medium">{{ $question }}</dt>
                        <dd class="mt-2 text-gray-600 dark:text-gray-400">{{ $reponse }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    <x-site.appel />
@endsection
