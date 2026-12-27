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
    // Phrase courte sous chaque lien du menu
    $resumes = [
        'site.fonctionnalites' => __('Inscriptions, notes, bulletins, absences et paiements.'),
        'site.parcours' => __('Le suivi de chaque élève, d\'une année à l\'autre.'),
        'site.tarifs' => __('Les formules et ce qu\'elles comprennent.'),
        'site.securite' => __('La protection des données de votre école.'),
    ];
    $whatsapp = \App\Support\Site::whatsapp();
    $telephones = \App\Support\Site::telephones();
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

    {{-- Animations : préparées avant l'affichage ; si le script ne se charge pas, tout reste visible --}}
    <script>
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.documentElement.classList.add('motion');
            setTimeout(function () { if (!window.motionPret) document.documentElement.classList.remove('motion'); }, 2500);
        }
    </script>
    @include('layouts.partials.tete')
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/site.js'])
    @stack('tete')
</head>

<body class="site overflow-x-hidden bg-white font-sans text-gray-900 antialiased selection:bg-primary-200 selection:text-primary-950 dark:bg-[#07090d] dark:text-gray-100">
    <a href="#contenu" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:shadow">{{ __('Aller au contenu') }}</a>

    <header data-entete x-data="{ menu: false }" @keydown.escape.window="menu = false" :class="menu && 'defile menu-ouvert'"
            x-effect="document.documentElement.classList.toggle('overflow-hidden', menu)"
            class="fixed inset-x-0 top-0 z-50 border-b border-transparent">
        <div class="mx-auto flex h-20 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('site.accueil') }}" class="group flex items-center gap-2.5" aria-label="GEST'PARC, {{ __('accueil') }}">
                <img src="{{ asset('image_icon/android-icon-144x144.png') }}" alt="" width="36" height="36" class="h-9 w-9 rounded-lg object-contain transition duration-500 group-hover:rotate-[-8deg] group-hover:scale-110">
                <span class="font-display text-xl font-bold tracking-tight">GEST'PARC<span class="text-primary-600 dark:text-primary-400">.</span></span>
            </a>
            <div class="flex items-center gap-2 whitespace-nowrap sm:gap-3">
                @include('layouts.partials.choix-theme', ['carre' => true])
                <a href="{{ route('login') }}" class="hidden px-2 py-2 text-sm font-medium text-gray-800 transition hover:text-primary-700 dark:text-gray-200 dark:hover:text-primary-300 md:inline-flex">{{ __('Se connecter') }}</a>
                <a href="{{ route('site.demo') }}" class="{{ \App\Support\Site::BOUTON }} hidden md:inline-flex">
                    {{ __('Demander une démo') }}
                    <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" />
                </a>
                {{-- Bouton menu (icône seule) : ouvre les liens de navigation, sur ordinateur comme sur téléphone --}}
                <button type="button" @click="menu = !menu" :aria-expanded="menu.toString()" aria-controls="menu-site"
                        class="inline-flex items-center p-2 text-gray-800 transition hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-white/10">
                    <span class="sr-only" x-text="menu ? @js(__('Fermer le menu')) : @js(__('Ouvrir le menu'))">{{ __('Ouvrir le menu') }}</span>
                    <span aria-hidden="true" class="relative block h-5 w-5">
                        <span class="absolute left-0.5 right-0.5 top-[5px] h-0.5 bg-current transition duration-300" :class="menu && 'top-[9px] rotate-45'"></span>
                        <span class="absolute left-0.5 right-0.5 top-[9px] h-0.5 bg-current transition duration-300" :class="menu && 'opacity-0'"></span>
                        <span class="absolute left-0.5 right-0.5 top-[13px] h-0.5 bg-current transition duration-300" :class="menu && 'top-[9px] -rotate-45'"></span>
                    </span>
                </button>
            </div>
        </div>
        <div id="menu-site" x-show="menu" x-cloak
             x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             class="h-[calc(100dvh-5rem)] overflow-y-auto overscroll-contain border-t border-gray-100 dark:border-white/10">
            <div class="mx-auto grid max-w-7xl gap-10 px-4 pb-10 pt-4 sm:px-6 lg:grid-cols-12 lg:gap-16 lg:px-8 lg:pt-10">
                <nav class="lg:col-span-7" aria-label="{{ __('Menu principal') }}">
                    @foreach ($liens as $n => [$route, $libelle])
                        <a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif style="--d: {{ 60 + $n * 70 }}ms"
                           class="menu-lien group flex items-center gap-6 border-b border-gray-100 py-5 dark:border-white/10">
                            <span class="min-w-0">
                                <span class="block font-display text-xl font-semibold tracking-tight transition duration-300 group-hover:text-primary-600 dark:group-hover:text-primary-300 sm:text-2xl {{ request()->routeIs($route) ? 'text-primary-600 dark:text-primary-300' : '' }}">{{ $libelle }}</span>
                                <span class="mt-1 block text-sm text-gray-500 dark:text-gray-400">{{ $resumes[$route] }}</span>
                            </span>
                            <x-site.icone nom="fleche" class="ml-auto h-5 w-5 shrink-0 -translate-x-2 text-gray-300 transition duration-300 group-hover:translate-x-0 group-hover:text-primary-600 dark:text-gray-600 dark:group-hover:text-primary-300" />
                        </a>
                    @endforeach
                </nav>
                <div class="menu-lien space-y-8 lg:col-span-4 lg:col-start-9 lg:border-l lg:pt-5 lg:border-gray-100 lg:pl-10 lg:dark:border-white/10" style="--d: 360ms">
                    <div class="grid gap-2 md:hidden">
                        <a href="{{ route('site.demo') }}" class="{{ \App\Support\Site::BOUTON }} w-full">{{ __('Demander une démo') }}
                            <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
                        <a href="{{ route('login') }}" class="{{ \App\Support\Site::BOUTON_CONTOUR }} w-full">{{ __('Se connecter') }}</a>
                    </div>
                    @if ($telephones || $whatsapp)
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-gray-400">{{ __('Nous joindre') }}</p>
                            <ul class="mt-4 space-y-2 text-base font-medium">
                                @foreach ($telephones as $tel)<li><a href="tel:{{ $tel['lien'] }}" class="whitespace-nowrap transition hover:text-primary-600 dark:hover:text-primary-300">{{ $tel['affiche'] }}</a></li>@endforeach
                                @if ($whatsapp)<li><a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="transition hover:text-primary-600 dark:hover:text-primary-300">WhatsApp</a></li>@endif
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div aria-hidden="true" data-progression class="absolute inset-x-0 bottom-0 h-0.5 origin-left scale-x-0 bg-gradient-to-r from-primary-400 to-primary-600"></div>
    </header>

    <main id="contenu">
        @yield('contenu')
    </main>

    <footer class="relative overflow-hidden border-t border-gray-100 bg-gray-50 dark:border-white/10 dark:bg-white/[0.02]">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 pb-10 pt-16 sm:px-6 md:grid-cols-4 lg:px-8">
            <div>
                <a href="{{ route('site.accueil') }}" class="flex items-center gap-2.5">
                    <img src="{{ asset('image_icon/android-icon-144x144.png') }}" alt="" width="32" height="32" class="h-8 w-8 rounded-lg object-contain">
                    <span class="font-bold">GEST'PARC</span>
                </a>
                <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">{{ __('La gestion de l\'école et le parcours de chaque élève, au même endroit.') }}</p>
            </div>
            <div>
                <h2 class="text-xs font-semibold uppercase tracking-widest text-gray-400">{{ __('Produit') }}</h2>
                <ul class="mt-4 space-y-2.5 text-sm text-gray-600 dark:text-gray-400">
                    @foreach ($liens as [$route, $libelle])
                        <li><a href="{{ route($route) }}" class="transition hover:text-gray-900 dark:hover:text-white">{{ $libelle }}</a></li>
                    @endforeach
                    <li><a href="{{ route('application-mobile') }}" class="transition hover:text-gray-900 dark:hover:text-white">{{ __('Application mobile') }}</a></li>
                </ul>
            </div>
            <div>
                <h2 class="text-xs font-semibold uppercase tracking-widest text-gray-400">{{ __('Contact') }}</h2>
                <ul class="mt-4 space-y-2.5 text-sm text-gray-600 dark:text-gray-400">
                    <li><a href="{{ route('site.demo') }}" class="transition hover:text-gray-900 dark:hover:text-white">{{ __('Demander une démo') }}</a></li>
                    @if (config('site.email'))<li><a href="mailto:{{ config('site.email') }}" class="transition hover:text-gray-900 dark:hover:text-white">{{ config('site.email') }}</a></li>@endif
                    @foreach ($telephones as $tel)<li><a href="tel:{{ $tel['lien'] }}" class="whitespace-nowrap transition hover:text-gray-900 dark:hover:text-white">{{ $tel['affiche'] }}</a></li>@endforeach
                    @if ($whatsapp)<li><a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="transition hover:text-gray-900 dark:hover:text-white">WhatsApp</a></li>@endif
                    @if (config('site.adresse'))<li>{{ config('site.adresse') }}</li>@endif
                </ul>
            </div>
            <div>
                <h2 class="text-xs font-semibold uppercase tracking-widest text-gray-400">{{ __('Informations légales') }}</h2>
                <ul class="mt-4 space-y-2.5 text-sm text-gray-600 dark:text-gray-400">
                    <li><a href="{{ route('site.mentions') }}" class="transition hover:text-gray-900 dark:hover:text-white">{{ __('Mentions légales') }}</a></li>
                    <li><a href="{{ route('site.confidentialite') }}" class="transition hover:text-gray-900 dark:hover:text-white">{{ __('Confidentialité') }}</a></li>
                    <li><a href="{{ route('site.conditions') }}" class="transition hover:text-gray-900 dark:hover:text-white">{{ __('Conditions d\'utilisation') }}</a></li>
                </ul>
            </div>
        </div>

        {{-- Grand nom de la marque, révélé en bas de page --}}
        <div aria-hidden="true" class="mx-auto max-w-7xl select-none px-4 sm:px-6 lg:px-8">
            <p data-reveal class="font-display whitespace-nowrap text-center text-[17vw] font-bold leading-[.8] tracking-tighter text-transparent [-webkit-text-stroke:1px_rgb(var(--p-300))] dark:[-webkit-text-stroke:1px_rgb(var(--p-700))] lg:text-[13.5rem]">GEST'PARC</p>
        </div>

        <div class="border-t border-gray-200 dark:border-white/10">
            <p class="mx-auto max-w-7xl px-4 py-6 text-sm text-gray-500 dark:text-gray-400 sm:px-6 lg:px-8">&copy; {{ date('Y') }} GEST'PARC. {{ __('Tous droits réservés.') }}</p>
        </div>
    </footer>

    @if ($whatsapp)
        <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="group fixed bottom-5 right-5 z-40 flex h-14 w-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-lg shadow-green-900/20 transition duration-300 hover:scale-110" title="{{ __('Écrire sur WhatsApp') }}">
            <span aria-hidden="true" class="absolute inset-1 rounded-full bg-[#25D366] opacity-30 motion-safe:animate-ping [animation-duration:3s]"></span>
            <span class="sr-only">{{ __('Écrire sur WhatsApp') }}</span>
            <svg class="relative h-7 w-7" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.6.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.290.17-1.41-.07-.13-.27-.2-.57-.35zM12.05 21.5h-.01a9.4 9.4 0 01-4.79-1.31l-.34-.2-3.56.93.95-3.47-.22-.36a9.4 9.4 0 01-1.44-5.01c0-5.2 4.23-9.43 9.43-9.43a9.4 9.4 0 016.670 2.77 9.37 9.37 0 012.76 6.67c0 5.2-4.23 9.42-9.43 9.42zm8.03-17.45A11.27 11.27 0 0012.05.75C5.8.75.7 5.84.7 12.1c0 2 .52 3.95 1.52 5.67L.6 23.25l5.6-1.47a11.3 11.3 0 005.84 1.6c6.26 0 11.36-5.1 11.36-11.35 0-3.03-1.18-5.88-3.32-8.02z"/></svg>
        </a>
    @endif
</body>

</html>
