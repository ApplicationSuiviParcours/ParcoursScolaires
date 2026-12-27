@extends('layouts.site')
@section('titre', __('Tarifs'))
@section('description', __('Les formules d\'abonnement GEST\'PARC pour les écoles : toutes les fonctionnalités, l\'application mobile et l\'accompagnement à la mise en place.'))

@php
    $inclus = [
        ['notes', __('Tous les modules')],
        ['mobile', __('Application mobile')],
        ['utilisateurs', __('Comptes illimités')],
        ['reglages', __('À vos couleurs')],
        ['sauvegarde', __('Sauvegarde quotidienne')],
        ['export', __('Exports PDF et Excel')],
        ['parcours', __('Mises à jour comprises')],
        ['message', __('Aide à la mise en place')],
    ];
    $questions = [
        [__('Y a-t-il des frais cachés ?'), __('Non. Le prix de la formule comprend tous les modules, l\'application mobile et les mises à jour.')],
        [__('Que se passe-t-il si notre effectif augmente ?'), __('Vous passez à la formule supérieure au renouvellement. Vos données restent les mêmes.')],
        [__('Que se passe-t-il à la fin de l\'abonnement ?'), __('Rien n\'est effacé. Après une période de grâce de :jours jours, l\'école passe en lecture seule : tout reste consultable et exportable pendant :mois mois.', ['jours' => config('abonnement.tolerance_jours'), 'mois' => config('abonnement.conservation_mois')])],
        [__('Comment payer l\'abonnement ?'), __('Les modalités de paiement sont précisées avec votre devis, selon votre pays.')],
    ];
@endphp

@section('contenu')
    @php
        $wa = \App\Support\Site::whatsapp();
        $nb = $formules->count();
    @endphp
    <x-site.entete-page :titre="__('Un abonnement simple, tout compris')"
        :texte="__('Toutes les fonctionnalités dans chaque formule. Le prix dépend de l\'effectif.')" />

    <section class="py-20 lg:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if ($nb === 0 || ! config('site.prix_publics'))
                {{-- Devis sur mesure (choix actuel ; SITE_PRIX_PUBLICS=true affiche les formules actives), avec ce qui est compris --}}
                <div data-reveal class="mx-auto grid max-w-5xl overflow-hidden bg-white shadow-[0_30px_70px_-35px_rgb(15_23_42/.35)] dark:bg-gray-900 lg:grid-cols-2">
                    <div class="relative overflow-hidden bg-[#2C4E9A] p-8 text-white sm:p-12">
                        <img aria-hidden="true" src="{{ asset('images/logo-gestparc-embleme.png') }}" alt="" class="pointer-events-none absolute -bottom-16 -right-16 w-64 select-none opacity-[0.08]">
                        <p class="relative text-sm font-semibold text-[#F2BA22]">{{ __('Devis sur mesure') }}</p>
                        <h2 class="relative mt-3 font-display text-3xl font-semibold leading-tight tracking-tight sm:text-4xl">{{ __('Un prix adapté à votre école') }}</h2>
                        <p class="relative mt-4 text-white/80">{{ __('Dites-nous combien d\'élèves vous accueillez : nous vous envoyons un devis clair.') }}</p>
                        <div class="relative mt-10 flex flex-col gap-3">
                            <a href="{{ route('site.demo') }}" class="group inline-flex items-center justify-center gap-2 bg-[#F2BA22] px-6 py-3.5 text-sm font-semibold text-[#1a1230] transition hover:bg-[#ffcd45]">{{ __('Demander un devis') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
                            @if ($wa)
                                <a href="{{ $wa }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2 bg-[#ffffff] px-6 py-3.5 text-sm font-semibold text-[#2C4E9A] transition hover:bg-[#eef2fb]"><x-site.icone nom="message" class="h-4 w-4" />{{ __('Demander sur WhatsApp') }}</a>
                            @endif
                        </div>
                    </div>
                    <div class="flex flex-col justify-center p-8 sm:p-12">
                        <p class="font-semibold">{{ __('Compris dans toutes les formules') }}</p>
                        <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                            @foreach ($inclus as [$icone, $point])
                                <li class="flex items-center gap-3 text-sm"><x-site.icone :nom="$icone" class="h-5 w-5 flex-shrink-0 text-primary-600 dark:text-primary-400" /><span>{{ $point }}</span></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @else
                {{-- Les formules publiées par GEST'PARC --}}
                <div data-stagger="120" class="mx-auto grid max-w-6xl items-stretch gap-6 {{ $nb >= 3 ? 'lg:grid-cols-3' : ($nb === 2 ? 'md:grid-cols-2 max-w-4xl' : 'max-w-md') }}">
                    @foreach ($formules as $i => $formule)
                        @php $avant = $nb >= 3 && $i === 1; @endphp
                        <div data-reveal class="relative flex flex-col overflow-hidden p-8 sm:p-10 {{ $avant ? 'bg-[#2C4E9A] text-white shadow-[0_30px_70px_-30px_rgb(44_78_154/.6)]' : 'bg-white shadow-[0_20px_50px_-30px_rgb(15_23_42/.3)] dark:bg-gray-900' }}">
                            @if ($avant)<div aria-hidden="true" class="absolute inset-x-0 top-0 h-1 bg-[#F2BA22]"></div>@endif
                            <h2 class="font-display text-xl font-semibold">{{ $formule->nom }}</h2>
                            <p class="mt-1 text-sm {{ $avant ? 'text-white/70' : 'text-gray-500 dark:text-gray-400' }}">
                                {{ $formule->max_eleves ? __('Jusqu\'à :n élèves', ['n' => number_format($formule->max_eleves, 0, ',', "\u{00A0}")]) : __('Élèves sans limite') }}
                            </p>
                            <p class="mt-8 flex flex-wrap items-baseline gap-x-2">
                                <span class="font-display text-4xl font-semibold tracking-tight">{{ \App\Models\Abonnement::prix($formule->prix) }}</span>
                                <span class="text-sm {{ $avant ? 'text-white/70' : 'text-gray-500 dark:text-gray-400' }}">/ {{ $formule->duree_mois === 12 ? __('an') : trans_choice(':n mois|:n mois', $formule->duree_mois, ['n' => $formule->duree_mois]) }}</span>
                            </p>
                            <ul class="mt-8 space-y-3 text-sm">
                                @foreach (array_slice($inclus, 0, 5) as [$icone, $point])
                                    <li class="flex items-center gap-3"><x-site.icone nom="coche-rond" class="h-5 w-5 flex-shrink-0 {{ $avant ? 'text-[#F2BA22]' : 'text-primary-600 dark:text-primary-400' }}" />{{ $point }}</li>
                                @endforeach
                            </ul>
                            <div class="mt-auto pt-10"><a href="{{ route('site.demo') }}" class="inline-flex w-full items-center justify-center gap-2 px-6 py-3.5 text-sm font-semibold transition {{ $avant ? 'bg-[#F2BA22] text-[#1a1230] hover:bg-[#ffcd45]' : 'bg-gray-950 text-white hover:bg-primary-600 dark:bg-white dark:text-gray-950' }}">{{ __('Demander une démo') }}</a></div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-20">
                    <x-site.titre-section :titre="__('Compris dans toutes les formules')" />
                    <ul data-reveal="fade" class="mx-auto mt-12 grid max-w-4xl gap-x-10 gap-y-5 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($inclus as [$icone, $point])
                            <li class="flex items-center gap-3 text-sm font-medium"><x-site.icone :nom="$icone" class="h-5 w-5 flex-shrink-0 text-primary-600 dark:text-primary-400" /><span>{{ $point }}</span></li>
                        @endforeach
                    </ul>
                    @if ($wa)
                        <p class="mt-10 text-center text-sm text-gray-600 dark:text-gray-400">{{ __('Une question sur les prix ?') }} <a href="{{ $wa }}" target="_blank" rel="noopener" class="font-semibold text-gray-950 dark:text-white">{{ __('Écrivez-nous sur WhatsApp') }}</a></p>
                    @endif
                </div>
            @endif
        </div>
    </section>

    {{-- Questions : elles s'ouvrent au clic, comme sur l'accueil --}}
    <section class="bg-gray-50 py-20 dark:bg-white/[0.02] lg:py-24">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <x-site.titre-section :titre="__('Questions sur les tarifs')" />
            <div x-data="{ ouverte: null }" class="mt-12 space-y-3">
                @foreach ($questions as $i => [$question, $reponse])
                    <div data-reveal class="bg-white dark:bg-white/5">
                        <h3>
                            <button type="button" @click="ouverte = ouverte === {{ $i }} ? null : {{ $i }}" :aria-expanded="(ouverte === {{ $i }}).toString()" aria-controls="tarif-{{ $i }}"
                                    class="flex w-full items-center justify-between gap-6 px-6 py-5 text-left font-medium">
                                {{ $question }}
                                <span aria-hidden="true" class="flex-shrink-0 text-gray-400 transition-transform duration-300" :class="ouverte === {{ $i }} ? '-rotate-90' : 'rotate-90'"><x-site.icone nom="chevron" class="h-5 w-5" /></span>
                            </button>
                        </h3>
                        <div id="tarif-{{ $i }}" class="repli" :class="ouverte === {{ $i }} && 'ouvert'">
                            <div><p class="px-6 pb-5 text-gray-600 dark:text-gray-400">{{ $reponse }}</p></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
