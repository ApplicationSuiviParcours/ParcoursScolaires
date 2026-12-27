{{-- Site de présentation public. Chaque page donne @section('titre') et @section('description'). --}}
@php
    $titre = trim($__env->yieldContent('titre'));
    $titreComplet = $titre ? $titre . ' · GEST’PARC' : 'GEST’PARC · ' . __('Gestion scolaire et parcours des élèves');
    $description = trim($__env->yieldContent('description')) ?: __('Logiciel de gestion scolaire en ligne : inscriptions, notes, bulletins, absences, paiements et suivi du parcours de chaque élève, avec une application mobile pour les familles.');
    $liens = [
        ['site.fonctionnalites', __('Fonctionnalités')],
        ['site.parcours', __('Parcours scolaire')],
        ['site.tarifs', __('Tarifs')],
        ['site.securite', __('Sécurité')],
    ];
    $icones = ['site.fonctionnalites' => 'ecole', 'site.parcours' => 'parcours', 'site.tarifs' => 'finances', 'site.securite' => 'bouclier'];
    // Nom de la page ouverte, affiché à côté du logo (rien sur l'accueil)
    $pageActuelle = collect($liens)->first(fn ($l) => request()->routeIs($l[0]))[1]
        ?? (request()->routeIs('site.demo') ? __('Démo') : (request()->routeIs('site.mentions', 'site.confidentialite', 'site.conditions') ? __('Informations légales') : null));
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
            <div class="flex min-w-0 items-center gap-4">
                <a href="{{ route('site.accueil') }}" class="group flex items-center" aria-label="GEST'PARC, {{ __('accueil') }}">
                    <x-site.logo />
                </a>
                @if ($pageActuelle)
                    <span class="hidden items-center gap-4 text-sm font-medium text-gray-500 dark:text-gray-400 md:flex"><span aria-hidden="true" class="h-6 w-px bg-gray-200 dark:bg-white/15"></span><span aria-current="page">{{ $pageActuelle }}</span></span>
                @endif
            </div>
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
             class="h-[calc(100dvh-5rem)] overflow-y-auto overscroll-contain border-t border-gray-100 bg-white dark:border-white/10 dark:bg-[#07090d] lg:h-auto lg:max-h-[calc(100dvh-5rem)] lg:border-b lg:shadow-[0_30px_60px_-30px_rgb(15_23_42/.35)]">
            <div class="mx-auto grid max-w-7xl gap-10 px-4 pb-10 pt-6 sm:px-6 lg:grid-cols-12 lg:gap-12 lg:px-8 lg:py-10">
                <nav class="grid gap-1 sm:grid-cols-2 lg:col-span-8" aria-label="{{ __('Menu principal') }}">
                    @foreach ($liens as $n => [$route, $libelle])
                        @php $ici = request()->routeIs($route); @endphp
                        <a href="{{ route($route) }}" @if($ici) aria-current="page" @endif style="--d: {{ 60 + $n * 60 }}ms"
                           class="menu-lien group flex items-start gap-4 p-4 transition-colors duration-300 hover:bg-gray-50 dark:hover:bg-white/5 {{ $ici ? 'bg-gray-50 dark:bg-white/5' : '' }}">
                            <x-site.icone :nom="$icones[$route]" class="mt-0.5 h-6 w-6 flex-shrink-0 text-primary-600 dark:text-primary-400" />
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center gap-2 font-display text-lg font-semibold tracking-tight">{{ $libelle }}
                                    @if ($ici)<span class="font-sans text-[13px] font-medium tracking-normal text-primary-600 dark:text-primary-400">{{ __('Vous êtes ici') }}</span>@endif
                                </span>
                                <span class="mt-1 block text-sm text-gray-500 dark:text-gray-400">{{ $resumes[$route] }}</span>
                            </span>
                            <x-site.icone nom="fleche" class="mt-1 h-5 w-5 shrink-0 text-gray-400 transition duration-300 group-hover:translate-x-1 group-hover:text-primary-600 dark:text-gray-500 dark:group-hover:text-primary-300" />
                        </a>
                    @endforeach
                </nav>
                <div class="menu-lien space-y-8 lg:col-span-4 lg:border-l lg:border-gray-100 lg:pl-10 lg:dark:border-white/10" style="--d: 300ms">
                    <div class="grid gap-2 md:hidden">
                        <a href="{{ route('site.demo') }}" class="{{ \App\Support\Site::BOUTON }} w-full">{{ __('Demander une démo') }}
                            <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
                        <a href="{{ route('login') }}" class="{{ \App\Support\Site::BOUTON_CONTOUR }} w-full">{{ __('Se connecter') }}</a>
                    </div>
                    @if ($telephones || $whatsapp)
                        <div>
                            <p class="text-sm font-semibold">{{ __('Nous joindre') }}</p>
                            <ul class="mt-4 space-y-3 text-sm">
                                @foreach ($telephones as $tel)
                                    <li><a href="tel:{{ $tel['lien'] }}" class="inline-flex items-center gap-3 whitespace-nowrap text-gray-700 transition hover:text-primary-600 dark:text-gray-300 dark:hover:text-primary-300"><x-site.icone nom="telephone" class="h-4 w-4 text-gray-400" />{{ $tel['affiche'] }}</a></li>
                                @endforeach
                                @if ($whatsapp)
                                    <li><a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="inline-flex items-center gap-3 text-gray-700 transition hover:text-primary-600 dark:text-gray-300 dark:hover:text-primary-300"><x-site.icone nom="message" class="h-4 w-4 text-[#25D366]" />{{ __('Écrire sur WhatsApp') }}</a></li>
                                @endif
                            </ul>
                        </div>
                    @endif
                    <p class="hidden text-sm text-gray-500 dark:text-gray-400 lg:block">{{ __('La démonstration est gratuite. Nous vous recontactons pour fixer un moment.') }}</p>
                </div>
            </div>
        </div>
        {{-- Fond assombri sous le menu, sur grand écran : un clic le referme --}}
        <div x-show="menu" x-cloak x-transition.opacity @click="menu = false" aria-hidden="true" class="fixed inset-x-0 bottom-0 top-20 -z-10 hidden bg-gray-950/40 lg:block"></div>
        <div aria-hidden="true" data-progression x-show="!menu" class="absolute inset-x-0 bottom-0 h-0.5 origin-left scale-x-0 bg-gradient-to-r from-[#2C4E9A] via-[#713F7E] to-[#F2BA22]"></div>
    </header>

    <main id="contenu">
        @yield('contenu')
    </main>

    @php
        // Couleurs du logo GEST'PARC
        $lienPied = 'text-white/65 transition-colors hover:text-white';
        $titrePied = 'text-[13px] font-semibold uppercase tracking-[0.12em] text-[#F2BA22]';
        $pastille = 'flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full';
    @endphp
    <footer x-data class="relative overflow-hidden bg-[#1a1230] text-white">
        {{-- Liseré aux trois couleurs du logo --}}
        <div aria-hidden="true" class="flex h-1"><span class="flex-1 bg-[#2C4E9A]"></span><span class="flex-1 bg-[#713F7E]"></span><span class="flex-1 bg-[#F2BA22]"></span></div>
        {{-- Halo discret de l'emblème, en fond --}}
        <img aria-hidden="true" src="{{ asset('images/logo-gestparc-embleme.png') }}" alt="" class="pointer-events-none absolute -right-24 -top-10 hidden w-[26rem] select-none opacity-[0.05] lg:block">

        <div class="relative mx-auto grid max-w-7xl gap-12 px-4 py-16 sm:px-6 lg:grid-cols-12 lg:gap-8 lg:px-8 lg:py-20">
            {{-- La marque et le contact --}}
            <div class="lg:col-span-5">
                <a href="{{ route('site.accueil') }}" class="group inline-flex" aria-label="GEST'PARC, {{ __('accueil') }}">
                    <x-site.logo petit clair />
                </a>
                <p class="mt-5 max-w-sm text-sm leading-relaxed text-white/65">{{ __('La gestion de l\'école et le parcours de chaque élève, au même endroit.') }}</p>

                <ul class="mt-8 space-y-3 text-sm">
                    @foreach ($telephones as $tel)
                        <li><a href="tel:{{ $tel['lien'] }}" class="group/c inline-flex items-center gap-3 whitespace-nowrap {{ $lienPied }}"><span class="{{ $pastille }} bg-[#2C4E9A]/35 text-[#9db4ec] transition group-hover/c:bg-[#2C4E9A] group-hover/c:text-white"><x-site.icone nom="telephone" class="h-4 w-4" /></span>{{ $tel['affiche'] }}</a></li>
                    @endforeach
                    @if ($whatsapp)
                        <li><a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="group/c inline-flex items-center gap-3 {{ $lienPied }}"><span class="{{ $pastille }} bg-[#25D366]/15 text-[#25D366] transition group-hover/c:bg-[#25D366] group-hover/c:text-white"><svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.030-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.6.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35zM12.05 21.5h-.01a9.4 9.4 0 01-4.79-1.31l-.34-.2-3.56.93.95-3.47-.22-.36a9.4 9.4 0 01-1.44-5.01c0-5.2 4.23-9.43 9.43-9.43a9.4 9.4 0 016.67 2.77 9.37 9.37 0 012.76 6.67c0 5.2-4.23 9.42-9.43 9.42zm8.03-17.45A11.27 11.27 0 0012.05.75C5.8.75.7 5.84.7 12.1c0 2 .52 3.95 1.52 5.67L.6 23.25l5.6-1.47a11.3 11.3 0 005.84 1.6c6.26 0 11.36-5.1 11.36-11.35 0-3.03-1.18-5.88-3.32-8.02z"/></svg></span>{{ __('Écrire sur WhatsApp') }}</a></li>
                    @endif
                    @if (config('site.email'))
                        <li><a href="mailto:{{ config('site.email') }}" class="group/c inline-flex items-center gap-3 {{ $lienPied }}"><span class="{{ $pastille }} bg-[#713F7E]/40 text-[#d9b3e3] transition group-hover/c:bg-[#713F7E] group-hover/c:text-white"><x-site.icone nom="mail" class="h-4 w-4" /></span>{{ config('site.email') }}</a></li>
                    @endif
                    @if (config('site.adresse'))
                        <li class="flex items-center gap-3 text-white/65"><span class="{{ $pastille }} bg-[#F2BA22]/15 text-[#F2BA22]"><x-site.icone nom="lieu" class="h-4 w-4" /></span>{{ config('site.adresse') }}</li>
                    @endif
                </ul>
            </div>

            {{-- Les liens --}}
            <div class="grid gap-10 sm:grid-cols-3 lg:col-span-7">
                <div>
                    <h2 class="{{ $titrePied }}">{{ __('Produit') }}</h2>
                    <ul class="mt-5 space-y-3 text-sm">
                        @foreach ($liens as [$route, $libelle])
                            <li><a href="{{ route($route) }}" class="{{ $lienPied }}">{{ $libelle }}</a></li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    <h2 class="{{ $titrePied }}">{{ __('Démarrer') }}</h2>
                    <ul class="mt-5 space-y-3 text-sm">
                        <li><a href="{{ route('site.demo') }}" class="{{ $lienPied }}">{{ __('Demander une démo') }}</a></li>
                        <li><a href="{{ route('application-mobile') }}" class="{{ $lienPied }}">{{ __('Application mobile') }}</a></li>
                        <li><a href="{{ route('login') }}" class="{{ $lienPied }}">{{ __('Se connecter') }}</a></li>
                    </ul>
                </div>
                <div>
                    <h2 class="{{ $titrePied }}">{{ __('Légal') }}</h2>
                    <ul class="mt-5 space-y-3 text-sm">
                        <li><a href="{{ route('site.mentions') }}" class="{{ $lienPied }}">{{ __('Mentions légales') }}</a></li>
                        <li><a href="{{ route('site.confidentialite') }}" class="{{ $lienPied }}">{{ __('Confidentialité') }}</a></li>
                        <li><a href="{{ route('site.conditions') }}" class="{{ $lienPied }}">{{ __('Conditions d\'utilisation') }}</a></li>
                    </ul>
                </div>

                {{-- Bandeau démo, sous les liens --}}
                <div class="flex flex-col gap-4 border-t border-white/10 pt-8 sm:col-span-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="font-display text-lg font-semibold">{{ __('Prêt à équiper votre école ?') }}</p>
                        <p class="mt-1 text-sm text-white/60">{{ __('Une démonstration gratuite, en direct.') }}</p>
                    </div>
                    <a href="{{ route('site.demo') }}" class="group inline-flex flex-shrink-0 items-center justify-center gap-2 bg-[#F2BA22] px-5 py-3 text-sm font-semibold text-[#1a1230] transition hover:bg-[#ffcd45]">{{ __('Demander une démo') }} <x-site.icone nom="fleche" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" /></a>
                </div>
            </div>
        </div>

        {{-- Barre du bas --}}
        <div class="relative border-t border-white/10">
            <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-6 text-sm text-white/55 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                <p>&copy; {{ date('Y') }} GEST’PARC. {{ __('Tous droits réservés.') }}</p>
                <div class="flex items-center gap-6">
                    <a href="{{ route('site.securite') }}" class="inline-flex items-center gap-2 {{ $lienPied }}"><x-site.icone nom="bouclier" class="h-4 w-4 text-[#F2BA22]" />{{ __('Données protégées') }}</a>
                    <a href="#" @click.prevent="scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })"
                       class="flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-[#F2BA22] hover:text-[#1a1230]">
                        <span class="sr-only">{{ __('Haut de page') }}</span><x-site.icone nom="haut" class="h-4 w-4" />
                    </a>
                </div>
            </div>
        </div>
    </footer>

    @if ($whatsapp)
        {{-- Bouton WhatsApp : petit, il n'apparaît qu'après le haut de page et s'efface au bas de page (le contact y est déjà) --}}
        <a href="{{ $whatsapp }}" target="_blank" rel="noopener" title="{{ __('Écrire sur WhatsApp') }}"
           x-data="{ montre: false, pied: false }"
           x-init="const m = () => montre = scrollY > 500; m(); addEventListener('scroll', m, { passive: true }); new IntersectionObserver((e) => pied = e[0].isIntersecting).observe(document.querySelector('footer'))"
           :class="montre && !pied ? 'opacity-100 translate-y-0' : 'pointer-events-none opacity-0 translate-y-3'"
           class="fixed bottom-4 right-4 z-40 flex h-12 w-12 items-center justify-center rounded-full bg-[#25D366] text-white opacity-0 shadow-md shadow-green-900/20 transition duration-300 hover:bg-[#1ebe5b] sm:bottom-6 sm:right-6">
            <span class="sr-only">{{ __('Écrire sur WhatsApp') }}</span>
            <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.6.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.290.17-1.41-.07-.13-.27-.2-.57-.35zM12.05 21.5h-.01a9.4 9.4 0 01-4.79-1.31l-.34-.2-3.56.93.95-3.47-.22-.36a9.4 9.4 0 01-1.44-5.01c0-5.2 4.23-9.43 9.43-9.43a9.4 9.4 0 016.670 2.77 9.37 9.37 0 012.76 6.67c0 5.2-4.23 9.42-9.43 9.42zm8.03-17.45A11.27 11.27 0 0012.05.75C5.8.75.7 5.84.7 12.1c0 2 .52 3.95 1.52 5.67L.6 23.25l5.6-1.47a11.3 11.3 0 005.84 1.6c6.26 0 11.36-5.1 11.36-11.35 0-3.03-1.18-5.88-3.32-8.02z"/></svg>
        </a>
    @endif
</body>

</html>
