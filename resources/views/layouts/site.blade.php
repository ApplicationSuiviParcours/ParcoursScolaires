{{-- Site de présentation public. Chaque page donne @section('titre') et @section('description'). --}}
@php
    $titre = trim($__env->yieldContent('titre'));
    $titreComplet = $titre ? $titre . ' · GEST\'PARC' : 'GEST\'PARC · ' . __('Gestion scolaire et parcours des élèves');
    $description = trim($__env->yieldContent('description')) ?: __('Logiciel de gestion scolaire en ligne : inscriptions, notes, bulletins, absences, paiements et suivi du parcours de chaque élève, avec une application mobile pour les familles.');
    $liens = [
        ['site.fonctionnalites', __('Fonctionnalités')],
        ['site.parcours', __('Parcours scolaire')],
        ['site.tarifs', __('Tarifs')],
        ['site.securite', __('Sécurité')],
    ];
    $whatsapp = config('site.whatsapp') ? 'https://wa.me/' . preg_replace('/\D/', '', config('site.whatsapp')) : null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titreComplet }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="alternate" hreflang="fr" href="{{ url()->current() }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('image_icon/favicon-32x32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('image_icon/apple-icon-180x180.png') }}">

    {{-- Aperçu quand le lien est partagé (WhatsApp, Facebook, LinkedIn…) --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="GEST'PARC">
    <meta property="og:locale" content="fr_FR">
    <meta property="og:title" content="{{ $titreComplet }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('image_icon/android-icon-192x192.png') }}">
    <meta name="twitter:card" content="summary">

    @include('layouts.partials.tete')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('tete')
</head>

<body class="bg-white font-sans text-gray-900 antialiased dark:bg-[#0a0d12] dark:text-gray-100">
    <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow">{{ __('Aller au contenu') }}</a>

    <header x-data="{ menu: false }" @keydown.escape.window="menu = false" class="sticky top-0 z-40 border-b border-gray-100 bg-white/90 backdrop-blur dark:border-white/10 dark:bg-[#0a0d12]/90">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
            <a href="{{ route('site.accueil') }}" class="flex items-center gap-2.5" aria-label="GEST'PARC, {{ __('accueil') }}">
                <img src="{{ asset('image_icon/android-icon-144x144.png') }}" alt="" width="36" height="36" class="h-9 w-9 rounded-xl object-contain">
                <span class="text-lg font-bold tracking-tight">GEST'PARC</span>
            </a>
            <nav class="hidden items-center gap-7 text-sm font-medium text-gray-600 dark:text-gray-300 lg:flex" aria-label="{{ __('Menu principal') }}">
                @foreach ($liens as [$route, $libelle])
                    <a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif
                       class="{{ request()->routeIs($route) ? 'text-primary-700 dark:text-primary-300' : 'hover:text-gray-900 dark:hover:text-white' }}">{{ $libelle }}</a>
                @endforeach
            </nav>
            <div class="flex items-center gap-2">
                @include('layouts.partials.choix-theme')
                <a href="{{ route('login') }}" class="{{ \App\Support\Ui::bouton('secondaire') }} hidden sm:inline-flex">{{ __('Se connecter') }}</a>
                <a href="{{ route('site.demo') }}" class="{{ \App\Support\Ui::bouton('principal') }} hidden sm:inline-flex">{{ __('Demander une démo') }}</a>
                <button type="button" @click="menu = !menu" :aria-expanded="menu.toString()" aria-controls="menu-mobile" class="rounded-full border border-gray-200 p-2 text-gray-600 dark:border-white/10 dark:text-gray-300 lg:hidden">
                    <span class="sr-only">{{ __('Menu') }}</span>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
            </div>
        </div>
        <nav id="menu-mobile" x-show="menu" x-cloak class="space-y-1 border-t border-gray-100 px-4 py-3 text-sm font-medium dark:border-white/10 lg:hidden" aria-label="{{ __('Menu principal') }}">
            @foreach ($liens as [$route, $libelle])
                <a href="{{ route($route) }}" class="block rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-white/5">{{ $libelle }}</a>
            @endforeach
            <div class="grid gap-2 pt-2 sm:grid-cols-2">
                <a href="{{ route('site.demo') }}" class="{{ \App\Support\Ui::bouton('principal') }} w-full">{{ __('Demander une démo') }}</a>
                <a href="{{ route('login') }}" class="{{ \App\Support\Ui::bouton('secondaire') }} w-full">{{ __('Se connecter') }}</a>
            </div>
        </nav>
    </header>

    <main id="contenu">
        @yield('contenu')
    </main>

    <footer class="border-t border-gray-100 bg-gray-50 dark:border-white/10 dark:bg-white/[0.02]">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-4">
            <div class="md:col-span-1">
                <a href="{{ route('site.accueil') }}" class="flex items-center gap-2.5">
                    <img src="{{ asset('image_icon/android-icon-144x144.png') }}" alt="" width="32" height="32" class="h-8 w-8 rounded-lg object-contain">
                    <span class="font-bold">GEST'PARC</span>
                </a>
                <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">{{ __('La gestion de l\'école et le parcours de chaque élève, au même endroit.') }}</p>
            </div>
            <div>
                <h2 class="text-sm font-semibold">{{ __('Produit') }}</h2>
                <ul class="mt-3 space-y-2 text-sm text-gray-600 dark:text-gray-400">
                    @foreach ($liens as [$route, $libelle])
                        <li><a href="{{ route($route) }}" class="hover:text-gray-900 dark:hover:text-white">{{ $libelle }}</a></li>
                    @endforeach
                    <li><a href="{{ route('application-mobile') }}" class="hover:text-gray-900 dark:hover:text-white">{{ __('Application mobile') }}</a></li>
                </ul>
            </div>
            <div>
                <h2 class="text-sm font-semibold">{{ __('Contact') }}</h2>
                <ul class="mt-3 space-y-2 text-sm text-gray-600 dark:text-gray-400">
                    <li><a href="{{ route('site.demo') }}" class="hover:text-gray-900 dark:hover:text-white">{{ __('Demander une démo') }}</a></li>
                    @if (config('site.email'))<li><a href="mailto:{{ config('site.email') }}" class="hover:text-gray-900 dark:hover:text-white">{{ config('site.email') }}</a></li>@endif
                    @if (config('site.telephone'))<li><a href="tel:{{ preg_replace('/[^0-9+]/', '', config('site.telephone')) }}" class="hover:text-gray-900 dark:hover:text-white">{{ config('site.telephone') }}</a></li>@endif
                    @if ($whatsapp)<li><a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="hover:text-gray-900 dark:hover:text-white">WhatsApp</a></li>@endif
                    @if (config('site.adresse'))<li>{{ config('site.adresse') }}</li>@endif
                </ul>
            </div>
            <div>
                <h2 class="text-sm font-semibold">{{ __('Informations légales') }}</h2>
                <ul class="mt-3 space-y-2 text-sm text-gray-600 dark:text-gray-400">
                    <li><a href="{{ route('site.mentions') }}" class="hover:text-gray-900 dark:hover:text-white">{{ __('Mentions légales') }}</a></li>
                    <li><a href="{{ route('site.confidentialite') }}" class="hover:text-gray-900 dark:hover:text-white">{{ __('Confidentialité') }}</a></li>
                    <li><a href="{{ route('site.conditions') }}" class="hover:text-gray-900 dark:hover:text-white">{{ __('Conditions d\'utilisation') }}</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-gray-200 dark:border-white/10">
            <p class="mx-auto max-w-6xl px-4 py-6 text-sm text-gray-500 dark:text-gray-400 sm:px-6">&copy; {{ date('Y') }} GEST'PARC. {{ __('Tous droits réservés.') }}</p>
        </div>
    </footer>

    @if ($whatsapp)
        <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="fixed bottom-5 right-5 z-40 flex h-14 w-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-lg hover:brightness-95" title="{{ __('Écrire sur WhatsApp') }}">
            <span class="sr-only">{{ __('Écrire sur WhatsApp') }}</span>
            <svg class="h-7 w-7" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.6.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35zM12.05 21.5h-.01a9.4 9.4 0 01-4.79-1.31l-.34-.2-3.56.93.95-3.47-.22-.36a9.4 9.4 0 01-1.44-5.01c0-5.2 4.23-9.43 9.43-9.43a9.4 9.4 0 016.67 2.77 9.37 9.37 0 012.76 6.67c0 5.2-4.23 9.42-9.43 9.42zm8.03-17.45A11.27 11.27 0 0012.05.75C5.8.75.7 5.84.7 12.1c0 2 .52 3.95 1.52 5.67L.6 23.25l5.6-1.47a11.3 11.3 0 005.84 1.6c6.26 0 11.36-5.1 11.36-11.35 0-3.03-1.18-5.88-3.32-8.02z"/></svg>
        </a>
    @endif
</body>

</html>
