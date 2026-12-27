<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>GEST'PARC — Gestion scolaire et parcours des élèves</title>
    <meta name="description" content="GEST'PARC réunit la gestion de l'école et le suivi du parcours de chaque élève : inscriptions, notes, bulletins, absences, emplois du temps, paiements et application mobile pour les familles.">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('image_icon/favicon-32x32.png') }}">

    @include('layouts.partials.tete')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

@php
    $modules = [
        ['Élèves et inscriptions', 'Dossiers, inscriptions, réinscriptions et liens avec les parents, avec un matricule unique par élève.', 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
        ['Notes et bulletins', 'Évaluations, saisie rapide des notes, moyennes, rangs, bulletins imprimables et tableau d\'honneur.', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
        ['Absences et présences', 'Appel par classe, justifications et alertes aux familles.', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
        ['Emplois du temps', 'Par classe et par enseignant, avec les salles et les horaires.', 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['Finances', 'Tarifs, paiements, reçus, retards de paiement et journal de caisse.', 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z'],
        ['Parcours scolaire', 'Décisions de fin d\'année, livret de parcours et certificats, d\'une année à l\'autre.', 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6'],
    ];
    $espaces = [
        ['Direction et secrétariat', 'Sur le site', 'Toute l\'école : élèves, classes, notes, finances, communication et réglages.'],
        ['Enseignants', 'Sur le site et le mobile', 'Leurs classes, les évaluations, la saisie des notes, l\'appel et leurs cours.'],
        ['Élèves et parents', 'Sur l\'application mobile', 'Notes, bulletins, absences, emploi du temps, paiements et parcours.'],
    ];
@endphp

<body class="bg-white font-sans text-gray-900 antialiased dark:bg-[#0a0d12] dark:text-gray-100">

    {{-- Barre du haut --}}
    <header x-data="{ menu: false }" class="sticky top-0 z-40 border-b border-gray-100 bg-white/90 backdrop-blur dark:border-white/10 dark:bg-[#0a0d12]/90">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
            <a href="/" class="flex items-center gap-2.5">
                <img src="{{ asset('image_icon/android-icon-144x144.png') }}" alt="" class="h-9 w-9 rounded-xl object-contain">
                <span class="text-lg font-bold tracking-tight">GEST'PARC</span>
            </a>
            <nav class="hidden items-center gap-8 text-sm font-medium text-gray-600 dark:text-gray-300 md:flex" aria-label="Sections">
                <a href="#modules" class="hover:text-gray-900 dark:hover:text-white">Fonctionnalités</a>
                <a href="#espaces" class="hover:text-gray-900 dark:hover:text-white">Pour qui</a>
                <a href="#mobile" class="hover:text-gray-900 dark:hover:text-white">Application mobile</a>
            </nav>
            <div class="flex items-center gap-2">
                @include('layouts.partials.choix-theme')
                <a href="{{ route('login') }}" class="{{ \App\Support\Ui::bouton('principal') }} hidden sm:inline-flex">Se connecter</a>
                <button type="button" @click="menu = !menu" :aria-expanded="menu.toString()" class="rounded-full border border-gray-200 p-2 text-gray-600 dark:border-white/10 dark:text-gray-300 md:hidden">
                    <span class="sr-only">Menu</span>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
            </div>
        </div>
        <nav x-show="menu" x-cloak @click="menu = false" class="space-y-1 border-t border-gray-100 px-4 py-3 text-sm font-medium dark:border-white/10 md:hidden" aria-label="Sections">
            <a href="#modules" class="block rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-white/5">Fonctionnalités</a>
            <a href="#espaces" class="block rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-white/5">Pour qui</a>
            <a href="#mobile" class="block rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-white/5">Application mobile</a>
            <a href="{{ route('login') }}" class="{{ \App\Support\Ui::bouton('principal') }} mt-2 w-full">Se connecter</a>
        </nav>
    </header>

    <main>
        {{-- Présentation --}}
        <section class="relative overflow-hidden">
            <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-[32rem] bg-gradient-to-b from-primary-50 to-transparent dark:from-primary-500/10"></div>
            <div class="relative mx-auto grid max-w-6xl items-center gap-12 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:py-24">
                <div>
                    <p class="inline-flex rounded-full border border-primary-200 bg-white px-3 py-1 text-xs font-medium text-primary-700 dark:border-primary-400/30 dark:bg-white/5 dark:text-primary-300">Gestion scolaire et suivi du parcours</p>
                    <h1 class="mt-5 text-4xl font-bold leading-tight tracking-tight sm:text-5xl">
                        Toute la vie de l'école,<br class="hidden sm:block">
                        <span class="text-primary-600 dark:text-primary-400">et le parcours de chaque élève.</span>
                    </h1>
                    <p class="mt-5 max-w-xl text-lg text-gray-600 dark:text-gray-300">
                        Inscriptions, notes, bulletins, absences, emplois du temps et paiements au même endroit.
                        Les familles suivent tout depuis leur téléphone.
                    </p>
                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                        <a href="{{ route('login') }}" class="{{ \App\Support\Ui::bouton('principal') }}">Se connecter</a>
                        <a href="#modules" class="{{ \App\Support\Ui::bouton('secondaire') }}">Découvrir les fonctionnalités</a>
                    </div>
                </div>

                {{-- Aperçu stylisé de l'interface (illustration, sans données réelles) --}}
                <div aria-hidden="true" class="relative hidden lg:block">
                    <div class="rounded-3xl border border-gray-200 bg-gray-100 p-3 shadow-xl shadow-primary-900/5 dark:border-white/10 dark:bg-white/5">
                        <div class="flex gap-3">
                            <div class="w-36 space-y-2 rounded-2xl bg-white p-3 dark:bg-gray-900">
                                <div class="mb-4 h-7 w-7 rounded-lg bg-primary-600"></div>
                                @foreach ([1, 0, 0, 0, 0, 0] as $actif)
                                    <div class="h-2.5 rounded-full {{ $actif ? 'bg-primary-200 dark:bg-primary-500/40' : 'bg-gray-100 dark:bg-white/10' }}"></div>
                                @endforeach
                            </div>
                            <div class="flex-1 space-y-3">
                                <div class="h-10 rounded-2xl bg-white dark:bg-gray-900"></div>
                                <div class="grid grid-cols-3 gap-3">
                                    <div class="h-20 rounded-2xl bg-gradient-to-br from-primary-600 to-primary-800"></div>
                                    <div class="h-20 rounded-2xl bg-white dark:bg-gray-900"></div>
                                    <div class="h-20 rounded-2xl bg-white dark:bg-gray-900"></div>
                                </div>
                                <div class="flex h-36 items-end gap-2 rounded-2xl bg-white p-4 dark:bg-gray-900">
                                    @foreach ([55, 80, 65, 90, 70, 85] as $h)
                                        <div class="flex-1 rounded-full bg-primary-500/70" style="height: {{ $h }}%"></div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Fonctionnalités --}}
        <section id="modules" class="scroll-mt-20 border-t border-gray-100 bg-gray-50 py-20 dark:border-white/10 dark:bg-white/[0.02]">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="max-w-2xl">
                    <h2 class="text-3xl font-bold tracking-tight">Ce que GEST'PARC fait pour votre école</h2>
                    <p class="mt-3 text-gray-600 dark:text-gray-300">Chaque école garde ses données, ses réglages (trimestres ou semestres, note maximale, seuil de passage) et sa couleur.</p>
                </div>
                <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($modules as [$titre, $texte, $icone])
                        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-white/10 dark:bg-gray-900">
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-primary-50 text-primary-700 dark:bg-primary-500/15 dark:text-primary-300">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icone }}"/></svg>
                            </span>
                            <h3 class="mt-4 font-semibold">{{ $titre }}</h3>
                            <p class="mt-1.5 text-sm text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Pour qui --}}
        <section id="espaces" class="scroll-mt-20 py-20">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <h2 class="text-3xl font-bold tracking-tight">Un espace pour chacun</h2>
                <div class="mt-10 grid gap-4 md:grid-cols-3">
                    @foreach ($espaces as [$qui, $ou, $texte])
                        <div class="rounded-2xl border border-gray-200 p-6 dark:border-white/10">
                            <p class="text-xs font-medium uppercase tracking-wide text-primary-700 dark:text-primary-300">{{ $ou }}</p>
                            <h3 class="mt-2 text-lg font-semibold">{{ $qui }}</h3>
                            <p class="mt-1.5 text-sm text-gray-600 dark:text-gray-400">{{ $texte }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Application mobile --}}
        <section id="mobile" class="scroll-mt-20 px-4 pb-20 sm:px-6">
            <div class="mx-auto flex max-w-6xl flex-col items-start justify-between gap-6 rounded-3xl bg-gradient-to-br from-primary-600 to-primary-900 p-8 text-white sm:p-12 lg:flex-row lg:items-center">
                <div class="max-w-xl">
                    <h2 class="text-2xl font-bold sm:text-3xl">Élèves et parents : tout est dans l'application mobile</h2>
                    <p class="mt-3 text-white/80">Notes, bulletins, absences, emploi du temps, paiements et parcours scolaire, avec le matricule et le mot de passe remis par l'école.</p>
                </div>
                <a href="{{ route('application-mobile') }}" class="inline-flex flex-shrink-0 items-center justify-center rounded-full bg-white px-6 py-3 text-sm font-semibold text-primary-700 shadow-sm hover:bg-primary-50 dark:bg-white dark:text-primary-700 dark:hover:bg-primary-50">Obtenir l'application</a>
            </div>
        </section>
    </main>

    <footer class="border-t border-gray-100 py-8 dark:border-white/10">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-3 px-4 text-sm text-gray-500 dark:text-gray-400 sm:flex-row sm:px-6">
            <p>&copy; {{ date('Y') }} GEST'PARC. Tous droits réservés.</p>
            <div class="flex gap-5">
                <a href="{{ route('login.enseignant') }}" class="hover:text-gray-900 dark:hover:text-white">Espace enseignant</a>
                <a href="{{ route('login.admin') }}" class="hover:text-gray-900 dark:hover:text-white">Administration</a>
            </div>
        </div>
    </footer>
</body>

</html>
