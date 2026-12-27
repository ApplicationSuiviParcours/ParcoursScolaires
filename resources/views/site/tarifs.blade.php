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
    <x-site.entete-page :surtitre="__('Tarifs')" :titre="__('Un abonnement simple, tout compris')"
        :texte="__('Toutes les formules donnent accès à toutes les fonctionnalités. Le prix dépend de l\'effectif de l\'école.')" />

    <section class="py-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            @if ($formules->isNotEmpty())
                <div class="grid gap-4 {{ $formules->count() >= 3 ? 'lg:grid-cols-3' : 'md:grid-cols-2' }}">
                    @foreach ($formules as $i => $formule)
                        @php $miseEnAvant = $formules->count() >= 3 && $i === 1; @endphp
                        <div class="flex flex-col rounded-2xl border p-8 {{ $miseEnAvant ? 'border-primary-500 ring-1 ring-primary-500 dark:border-primary-400 dark:ring-primary-400' : 'border-gray-200 dark:border-white/10' }}">
                            <h2 class="text-lg font-semibold">{{ $formule->nom }}</h2>
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                {{ $formule->max_eleves ? __('Jusqu\'à :n élèves', ['n' => number_format($formule->max_eleves, 0, ',', "\u{00A0}")]) : __('Élèves sans limite') }}
                            </p>
                            <p class="mt-6">
                                <span class="text-3xl font-bold tracking-tight">{{ \App\Models\Abonnement::prix($formule->prix) }}</span>
                                <span class="text-sm text-gray-500 dark:text-gray-400">/ {{ $formule->duree_mois === 12 ? __('an') : trans_choice(':n mois|:n mois', $formule->duree_mois, ['n' => $formule->duree_mois]) }}</span>
                            </p>
                            <a href="{{ route('site.demo') }}" class="{{ \App\Support\Ui::bouton($miseEnAvant ? 'principal' : 'secondaire') }} mt-8 w-full">{{ __('Demander une démo') }}</a>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="flex flex-col items-start justify-between gap-6 rounded-2xl border border-gray-200 p-8 dark:border-white/10 md:flex-row md:items-center">
                    <div>
                        <h2 class="text-xl font-semibold">{{ __('Un tarif adapté à la taille de votre école') }}</h2>
                        <p class="mt-2 text-gray-600 dark:text-gray-300">{{ __('Dites-nous combien d\'élèves vous accueillez : nous vous envoyons un devis clair, sans engagement.') }}</p>
                    </div>
                    <a href="{{ route('site.demo') }}" class="{{ \App\Support\Ui::bouton('principal') }} flex-shrink-0">{{ __('Demander un devis') }}</a>
                </div>
            @endif

            <div class="mt-12 rounded-2xl bg-gray-50 p-8 dark:bg-white/[0.03]">
                <h2 class="text-xl font-semibold">{{ __('Compris dans toutes les formules') }}</h2>
                <ul class="mt-6 grid gap-3 sm:grid-cols-2">
                    @foreach ($inclus as $point)
                        <li class="flex gap-3 text-sm"><x-site.icone nom="coche" class="mt-0.5 h-5 w-5 flex-shrink-0 text-primary-600 dark:text-primary-400" /><span>{{ $point }}</span></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    <section class="border-t border-gray-100 py-16 dark:border-white/10">
        <div class="mx-auto max-w-3xl px-4 sm:px-6">
            <h2 class="text-2xl font-bold tracking-tight">{{ __('Questions sur les tarifs') }}</h2>
            <dl class="mt-8 space-y-6">
                @foreach ($questions as [$question, $reponse])
                    <div>
                        <dt class="font-semibold">{{ $question }}</dt>
                        <dd class="mt-1.5 text-sm text-gray-600 dark:text-gray-400">{{ $reponse }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    <x-site.appel />
@endsection
