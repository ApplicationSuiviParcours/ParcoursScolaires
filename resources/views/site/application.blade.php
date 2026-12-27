@extends('layouts.site')
@section('titre', __('Application mobile'))
@section('description', __('L\'application mobile GEST\'PARC pour les élèves, les parents et les enseignants : notes, bulletins, absences, emploi du temps, paiements, cours et parcours scolaire.'))

@php
    $lien = config('app.application_mobile');
    $whatsapp = \App\Support\Site::whatsapp();
    $publics = [
        ['chapeau', __('Élèves'), __('Notes, bulletins, emploi du temps et cours de ses classes.')],
        ['utilisateurs', __('Parents'), __('Tous les enfants dans un seul compte : notes, absences, paiements et reçus.')],
        ['cours', __('Enseignants'), __('Leurs classes, l\'emploi du temps et les cours qu\'ils publient.')],
    ];
    $etapes = [
        ['mobile', __('Téléchargez l\'application'), __('Sur votre téléphone Android.')],
        ['cles', __('Recevez vos identifiants'), __('L\'école vous donne votre matricule et votre mot de passe.')],
        ['verifie', __('Connectez-vous'), __('Entrez votre matricule et votre mot de passe.')],
    ];
@endphp

@section('contenu')
    {{-- En-tête : texte et téléphone --}}
    <section class="overflow-hidden bg-gray-50 pt-20 dark:bg-white/[0.02]">
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 pt-14 sm:px-6 lg:grid-cols-2 lg:px-8 lg:pt-16">
            <div class="pb-4 text-center lg:pb-20 lg:text-left">
                <h1 data-reveal class="font-display text-[clamp(2.2rem,4.2vw,3.4rem)] font-semibold leading-[1.08] tracking-[-0.025em]">{{ __('La scolarité dans votre poche') }}</h1>
                <p data-reveal data-delai="120" class="mx-auto mt-6 max-w-lg text-lg leading-relaxed text-gray-600 dark:text-gray-300 lg:mx-0">{{ __('Élèves, parents et enseignants : utilisez l\'application mobile GEST’PARC pour tout suivre depuis votre téléphone.') }}</p>
                <div data-reveal data-delai="200" class="mt-8 flex flex-col items-center gap-3 sm:flex-row sm:justify-center lg:justify-start">
                    @if ($lien)
                        <a href="{{ $lien }}" target="_blank" rel="noopener" class="{{ \App\Support\Site::BOUTON }}"><x-site.icone nom="export" class="h-4 w-4" />{{ __('Télécharger l\'application') }}</a>
                    @else
                        <p class="max-w-md text-[15px] text-gray-600 dark:text-gray-300">
                            <span class="font-semibold text-gray-950 dark:text-white">{{ __('Bientôt sur Google Play.') }}</span>
                            {{ __('En attendant, demandez le lien à votre école') }}@if ($whatsapp) {{ __('ou') }} <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="font-medium text-primary-700 hover:underline dark:text-primary-300">{{ __('écrivez-nous sur WhatsApp') }}</a>@endif.
                        </p>
                    @endif
                </div>
            </div>
            <div aria-hidden="true" data-reveal class="flex h-[420px] justify-center sm:h-[520px]">
                <div class="w-[260px] flex-shrink-0 pt-4"><x-site.telephone><x-site.ecran-parent /></x-site.telephone></div>
            </div>
        </div>
    </section>

    {{-- Pour qui --}}
    <section class="py-20 lg:py-28">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-site.titre-section :titre="__('Une application, trois profils')" :texte="__('Chacun voit ce qui le concerne, et rien d\'autre.')" />
            <div class="mx-auto mt-16 grid max-w-5xl gap-12 md:grid-cols-3">
                @foreach ($publics as [$icone, $titre, $texte])
                    <article data-reveal class="text-center">
                        <x-site.icone :nom="$icone" class="mx-auto h-8 w-8 text-primary-600 dark:text-primary-400" />
                        <h3 class="mt-5 font-display text-xl font-medium tracking-tight">{{ $titre }}</h3>
                        <p class="mx-auto mt-2 max-w-xs text-[15px] leading-7 text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Comment se connecter --}}
    <section class="bg-gray-50 py-20 dark:bg-white/[0.03] lg:py-28">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-site.titre-section :titre="__('Comment se connecter')" />
            <ol class="relative mx-auto mt-16 grid max-w-5xl gap-14 md:grid-cols-3 md:gap-10">
                <span aria-hidden="true" class="absolute left-[16.6%] right-[16.6%] top-8 hidden h-0.5 bg-gradient-to-r from-[#2C4E9A] via-[#713F7E] to-[#F2BA22] opacity-60 md:block"></span>
                @foreach ($etapes as [$icone, $titre, $texte])
                    <li data-reveal class="relative text-center">
                        <span class="relative mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-primary-600 text-white shadow-[0_12px_30px_-12px_rgb(15_23_42/.5)] ring-8 ring-gray-50 dark:bg-primary-500 dark:ring-[#0b0d12]"><x-site.icone :nom="$icone" class="h-7 w-7" /></span>
                        <h3 class="mt-7 font-display text-xl font-medium tracking-tight">{{ $titre }}</h3>
                        <p class="mx-auto mt-3 max-w-[16rem] text-[15px] leading-7 text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                    </li>
                @endforeach
            </ol>
            <p class="mt-14 text-center text-[15px] text-gray-600 dark:text-gray-400">{{ __('Mot de passe oublié ? Utilisez le lien dans l\'application, ou demandez-en un nouveau à votre école.') }}</p>
        </div>
    </section>

    {{-- Personnel --}}
    <section class="py-16">
        <p class="px-4 text-center text-[15px] text-gray-600 dark:text-gray-400">
            {{ __('Personnel de l\'établissement ?') }}
            <a href="{{ route('login') }}" class="group ml-1 inline-flex items-center gap-1.5 font-semibold text-gray-950 dark:text-white">{{ __('Se connecter au site') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
        </p>
    </section>
@endsection
