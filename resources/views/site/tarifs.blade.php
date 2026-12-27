@extends('layouts.site')
@section('titre', __('Tarifs'))
@section('description', __('Les formules d\'abonnement GEST\'PARC pour les écoles : toutes les fonctionnalités, l\'application mobile et l\'accompagnement à la mise en place.'))

@php
    $inclus = [
        __('Tous les modules : élèves, notes, bulletins, absences, emplois du temps, paiements, cours, messages, parcours'),
        __('Application mobile pour les élèves, les parents et les enseignants'),
        __('Comptes illimités pour le personnel'),
        __('Espace aux couleurs de votre école'),
        __('Sauvegarde quotidienne des données'),
        __('Exports PDF et Excel'),
        __('Mises à jour comprises'),
        __('Aide à la mise en place'),
    ];
    $questions = [
        [__('Y a-t-il des frais cachés ?'), __('Non. Le prix de la formule comprend tous les modules, l\'application mobile et les mises à jour.')],
        [__('Que se passe-t-il si notre effectif augmente ?'), __('Vous passez à la formule supérieure au renouvellement. Vos données restent les mêmes.')],
        [__('Que se passe-t-il à la fin de l\'abonnement ?'), __('Rien n\'est effacé. Après une période de grâce de :jours jours, l\'école passe en lecture seule : tout reste consultable et exportable jusqu\'au renouvellement.', ['jours' => config('abonnement.tolerance_jours')])],
        [__('Comment payer l\'abonnement ?'), __('Les modalités de paiement sont précisées avec votre devis, selon votre pays.')],
    ];
@endphp

@section('contenu')
    <x-site.entete-page :surtitre="__('Tarifs')" :titre="__('Un abonnement simple, tout compris.')"
        :texte="__('Toutes les formules donnent accès à toutes les fonctionnalités. Le prix dépend de l\'effectif de l\'école.')" />

    <section class="py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if ($formules->isNotEmpty())
                <div data-stagger="120" class="grid border-l border-t border-gray-200 dark:border-white/10 {{ $formules->count() >= 3 ? 'lg:grid-cols-3' : 'md:grid-cols-2' }}">
                    @foreach ($formules as $i => $formule)
                        @php $miseEnAvant = $formules->count() >= 3 && $i === 1; @endphp
                        <div data-reveal data-spotlight class="flex flex-col border-b border-r border-gray-200 p-10 dark:border-white/10 {{ $miseEnAvant ? 'bg-gray-950 text-white dark:bg-white dark:text-gray-950' : '' }}">
                            <h2 class="text-lg font-semibold">{{ $formule->nom }}</h2>
                            <p class="mt-2 text-sm {{ $miseEnAvant ? 'text-white/60 dark:text-gray-500' : 'text-gray-500 dark:text-gray-400' }}">
                                {{ $formule->max_eleves ? __('Jusqu\'à :n élèves', ['n' => number_format($formule->max_eleves, 0, ',', "\u{00A0}")]) : __('Élèves sans limite') }}
                            </p>
                            <p class="mt-12">
                                <span class="font-display text-5xl font-semibold tracking-tight">{{ \App\Models\Abonnement::prix($formule->prix) }}</span>
                                <span class="mt-2 block text-sm {{ $miseEnAvant ? 'text-white/60 dark:text-gray-500' : 'text-gray-500 dark:text-gray-400' }}">/ {{ $formule->duree_mois === 12 ? __('an') : trans_choice(':n mois|:n mois', $formule->duree_mois, ['n' => $formule->duree_mois]) }}</span>
                            </p>
                            <a href="{{ route('site.demo') }}" class="{{ $miseEnAvant ? 'group inline-flex items-center justify-center gap-2 bg-white px-6 py-3.5 text-sm font-semibold text-gray-950 transition hover:bg-primary-200 dark:bg-gray-950 dark:text-white' : \App\Support\Site::BOUTON_CONTOUR }} mt-12 w-full">{{ __('Demander une démo') }}</a>
                        </div>
                    @endforeach
                </div>
            @else
                <div data-reveal data-spotlight class="flex flex-col items-start justify-between gap-8 border border-gray-200 p-10 dark:border-white/10 md:flex-row md:items-center">
                    <div>
                        <h2 class="text-3xl font-semibold tracking-tight">{{ __('Un tarif adapté à la taille de votre école') }}</h2>
                        <p class="mt-3 text-gray-600 dark:text-gray-300">{{ __('Dites-nous combien d\'élèves vous accueillez : nous vous envoyons un devis clair, sans engagement.') }}</p>
                    </div>
                    <a href="{{ route('site.demo') }}" class="{{ \App\Support\Site::BOUTON }} flex-shrink-0">{{ __('Demander un devis') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
                </div>
            @endif

            <div class="mt-24 grid gap-12 lg:grid-cols-[1fr_1.6fr]">
                <h2 data-split class="text-4xl font-semibold leading-[1.05] tracking-tight sm:text-5xl">{{ __('Compris dans toutes les formules.') }}</h2>
                <ul data-stagger="70" class="grid gap-px bg-gray-200 dark:bg-white/10 sm:grid-cols-2">
                    @foreach ($inclus as $point)
                        <li data-reveal class="flex gap-3 bg-white p-5 text-sm dark:bg-[#07090d]"><x-site.icone nom="coche" class="mt-0.5 h-5 w-5 flex-shrink-0 text-primary-600 dark:text-primary-400" /><span>{{ $point }}</span></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    <section class="border-t border-gray-100 bg-gray-50 py-24 dark:border-white/10 dark:bg-white/[0.02]">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-[1fr_1.6fr] lg:px-8">
            <h2 data-split class="text-4xl font-semibold leading-[1.05] tracking-tight sm:text-5xl">{{ __('Questions sur les tarifs.') }}</h2>
            <dl data-stagger="90" class="divide-y divide-gray-300 border-y border-gray-300 dark:divide-white/15 dark:border-white/15">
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
