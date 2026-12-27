@php
    $user = Auth::user();
    $anneeScolaireActive = \App\Models\AnneeScolaire::where('active', true)->first();

    // Libellé du rôle sous le nom
    $infoRole = 'Utilisateur';
    if ($user) {
        if ($user->isEnseignant() && $user->enseignant) {
            $infoRole = $user->enseignant->specialite ?: 'Enseignant';
        } elseif ($user->isAdmin()) {
            $infoRole = 'Administrateur';
        } elseif ($user->estSuperAdmin() || $user->isComptable()) {
            $infoRole = $user->getRoleLibelle();
        }
    }

    // En-tête de la page : un ancien bandeau (avec <h1>) est transformé en en-tête standard,
    // un en-tête simple donne son texte comme titre, un en-tête avec boutons est affiché tel quel.
    $enTete = $__env->yieldContent('header');
    $estBandeau = str_contains($enTete, '<h1');
    $aDesBoutons = ! $estBandeau && preg_match('/<(a|button|form)\b/', $enTete);
    $entete = $estBandeau ? \App\Support\EnteteDePage::depuis($enTete) : null;
    $titrePage = trim(html_entity_decode($__env->yieldContent('title'), ENT_QUOTES));
    if ($titrePage === '' && $entete && $entete['titre']) {
        $titrePage = $entete['titre'];
    } elseif (! $estBandeau && ! $aDesBoutons && trim($enTete) !== '') {
        $titrePage = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($enTete), ENT_QUOTES)));
    }

    // Pages refaites : explication et boutons donnés directement par la page
    $sousTitreSection = trim(html_entity_decode($__env->yieldContent('sous-titre'), ENT_QUOTES));
    $actionsSection = trim($__env->yieldContent('actions'));
    if (! $aDesBoutons && ($sousTitreSection !== '' || $actionsSection !== '')) {
        $entete ??= ['fil' => [], 'sousTitre' => null, 'actions' => []];
        $entete['sousTitre'] = $sousTitreSection !== '' ? $sousTitreSection : $entete['sousTitre'];
        if ($actionsSection !== '') {
            $entete['actions'][] = $actionsSection;
        }
    }

    $ecole = \App\Models\Etablissement::courant();
    $nomEcole = $user?->estSuperAdmin() ? 'Plateforme' : ($ecole->nom ?: config('app.name'));
    $logoEcole = ! $user?->estSuperAdmin() && $ecole->logo ? route('etablissement.logo', ['v' => substr(md5((string) $ecole->updated_at), 0, 8)]) : null;
    $initialesEcole = $ecole->sigle ?: collect(preg_split('/\s+/u', (string) $nomEcole))->filter()->take(2)->map(fn ($m) => mb_substr($m, 0, 1))->implode('');

    $initiale = mb_strtoupper(mb_substr($user->name ?? 'U', 0, 1));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Pages de connexion et application : pas dans les moteurs de recherche --}}
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $titrePage ? $titrePage . ' · ' : '' }}{{ config('app.name', 'GEST\'PARC') }}</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('image_icon/favicon-32x32.png') }}">

    @include('layouts.partials.tete')

    @stack('styles')

    <style>
        /* Affichage immédiat : les effets d'apparition et animations décoratives des pages sont coupés.
           Seules les roues de chargement tournent encore. */
        body *:not(.animate-spin), body *::before, body *::after {
            animation-duration: 0s !important;
            animation-delay: 0s !important;
            animation-iteration-count: 1 !important;
        }
    </style>

    {{-- En dernier : les classes de Tailwind priment sur les styles des pages --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="titres-manrope min-h-screen bg-gray-100 font-sans text-gray-900 antialiased dark:bg-[#0a0d12] dark:text-gray-100">

<div x-data="{ menuOuvert: false, confirmOpen: false }" @keydown.escape.window="menuOuvert = false" @resize.window="if (window.innerWidth >= 1024) menuOuvert = false">

    {{-- Fond assombri derrière le menu sur téléphone --}}
    <div x-show="menuOuvert" x-cloak class="fixed inset-0 z-40 bg-gray-900/50 lg:hidden" @click="menuOuvert = false" aria-hidden="true"></div>

    {{-- ===== Menu de gauche ===== --}}
    <aside class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col bg-white transition-transform duration-200 dark:bg-[#11161d] lg:inset-y-3 lg:left-3 lg:w-64 lg:translate-x-0 lg:rounded-2xl lg:border lg:border-gray-200/70 lg:shadow-sm dark:lg:border-white/10"
           :class="menuOuvert && 'translate-x-0'" aria-label="Navigation">

        {{-- École --}}
        <div class="flex flex-shrink-0 items-center gap-3 px-5 pb-4 pt-5">
            @if($logoEcole)
                <img src="{{ $logoEcole }}" alt="" class="h-12 w-12 flex-shrink-0 rounded-xl object-contain">
            @elseif($user?->estSuperAdmin())
                <img src="{{ asset('images/logo-gestparc-embleme.png') }}" alt="" width="48" height="48" class="h-12 w-12 flex-shrink-0 object-contain">
            @else
                <span class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-xl bg-primary-600 text-sm font-bold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($initialesEcole, 0, 3)) }}</span>
            @endif
            <div class="min-w-0 flex-1">
                <p class="line-clamp-2 text-sm font-semibold leading-tight text-gray-900 dark:text-white" title="{{ $nomEcole }}">{{ $nomEcole }}</p>
                <p class="mt-0.5 flex items-center gap-1.5 truncate text-xs font-medium text-gray-500 dark:text-gray-400">@unless($user?->estSuperAdmin())<img src="{{ asset('images/logo-gestparc-embleme.png') }}" alt="" width="16" height="16" class="h-4 w-4 object-contain">@endunless GEST’PARC</p>
            </div>
            <button type="button" @click="menuOuvert = false" class="rounded-lg p-1.5 text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/10 lg:hidden" aria-label="Fermer le menu">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        @include('layouts.partials.menu')

        {{-- Application mobile des élèves et des parents --}}
        @if(config('app.application_mobile') && ($user?->isAdmin() || $user?->isEnseignant()))
            <div class="flex-shrink-0 p-3">
                <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-primary-700 to-primary-950 p-4 text-white">
                    <svg class="absolute -right-6 -top-6 h-24 w-24 text-white/10" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="12"/></svg>
                    <p class="relative text-sm font-semibold">Application mobile</p>
                    <p class="relative mt-1 text-xs text-white/80">Élèves et parents y suivent notes, absences et paiements.</p>
                    <a href="{{ config('app.application_mobile') }}" target="_blank" rel="noopener" class="relative mt-3 flex w-full items-center justify-center rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-primary-800 hover:bg-white/90">Obtenir le lien</a>
                </div>
            </div>
        @endif
        <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">@csrf</form>
    </aside>

    {{-- ===== Partie principale ===== --}}
    <div class="flex min-h-screen flex-col lg:pl-[17.5rem]">

        {{-- Barre du haut --}}
        <div class="sticky top-0 z-30 bg-gray-100 dark:bg-[#0a0d12] lg:pr-3 lg:pt-3">
        <header class="flex h-16 flex-shrink-0 items-center gap-3 border-b border-gray-200/70 bg-white px-4 dark:border-white/10 dark:bg-[#11161d] sm:px-6 lg:rounded-2xl lg:border lg:shadow-sm">
            <button type="button" @click="menuOuvert = true" class="-ml-1 rounded-lg p-2 text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/10 lg:hidden" aria-label="Ouvrir le menu">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>

            <p class="hidden min-w-0 truncate text-sm text-gray-500 dark:text-gray-400 sm:block">
                @if($user?->estSuperAdmin())
                    Gestion de la plateforme
                @else
                    Année scolaire <span class="font-medium text-gray-700 dark:text-gray-200">{{ $anneeScolaireActive?->nom ?? 'non définie' }}</span>
                @endif
            </p>

            <div class="ml-auto flex items-center gap-1 sm:gap-2">
                @if($user?->isAdmin())
                    <form action="{{ route('search') }}" method="GET" role="search" class="relative hidden md:block">
                        <label for="recherche-globale" class="sr-only">Rechercher</label>
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input id="recherche-globale" type="search" name="q" value="{{ request('q') }}" placeholder="Rechercher un élève, une classe…"
                               class="w-56 rounded-full border border-gray-200 bg-gray-50 py-2 pl-9 pr-3 text-sm text-gray-900 placeholder:text-gray-400 focus:border-primary-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-white/10 dark:bg-white/5 dark:text-gray-100 lg:w-72">
                    </form>
                @endif

                @include('layouts.partials.choix-theme')

                {{-- Notifications --}}
                @php
                    $notificationCount = $user ? $user->unreadNotifications()->count() : 0;
                    $recentNotifications = $user ? $user->unreadNotifications()->latest()->limit(5)->get() : collect();
                @endphp
                <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                    <button type="button" @click="open = !open" :aria-expanded="open.toString()" title="Notifications"
                            class="relative rounded-full p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-gray-200">
                        <span class="sr-only">Notifications</span>
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        <span id="notificationBadge" class="absolute right-1 top-1 flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-semibold text-white ring-2 ring-white dark:ring-[#0d1117] {{ $notificationCount > 0 ? '' : 'hidden' }}">{{ $notificationCount > 99 ? '99+' : $notificationCount }}</span>
                    </button>

                    <div x-show="open" x-cloak @click.outside="open = false"
                         class="absolute right-0 z-50 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-gray-200 bg-white shadow-lg dark:border-white/10 dark:bg-[#1b212b]">
                        <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3 dark:border-white/10">
                            <p class="text-sm font-semibold text-gray-900 dark:text-white">Notifications @if($notificationCount)<span class="ml-1 text-gray-500 dark:text-gray-400">({{ $notificationCount }})</span>@endif</p>
                            @if($notificationCount > 0)
                                <form action="{{ route('notifications.read-all') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="text-xs font-medium text-primary-600 hover:text-primary-700 dark:text-primary-300">Tout marquer comme lu</button>
                                </form>
                            @endif
                        </div>
                        <div class="max-h-80 divide-y divide-gray-100 overflow-y-auto dark:divide-white/5">
                            @forelse($recentNotifications as $notification)
                                @php
                                    $pastille = ['success' => 'bg-green-500', 'warning' => 'bg-amber-500', 'error' => 'bg-red-500'][$notification->type] ?? 'bg-primary-500';
                                @endphp
                                <a href="{{ $notification->link ?? route('notifications.index') }}" class="flex gap-3 px-4 py-3 hover:bg-gray-50 dark:hover:bg-white/5">
                                    <span class="mt-1.5 h-2 w-2 flex-shrink-0 rounded-full {{ $pastille }}" aria-hidden="true"></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-medium text-gray-900 dark:text-gray-100">{{ $notification->title }}</span>
                                        <span class="mt-0.5 line-clamp-2 block text-xs text-gray-600 dark:text-gray-400">{{ $notification->message }}</span>
                                        <span class="mt-1 block text-xs text-gray-400 dark:text-gray-500">{{ $notification->created_at->diffForHumans() }}</span>
                                    </span>
                                </a>
                            @empty
                                <p class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">Aucune nouvelle notification.</p>
                            @endforelse
                        </div>
                        <a href="{{ route('notifications.index') }}" class="block border-t border-gray-100 px-4 py-2.5 text-center text-sm font-medium text-primary-600 hover:bg-gray-50 dark:border-white/10 dark:text-primary-300 dark:hover:bg-white/5">Voir toutes les notifications</a>
                    </div>
                </div>

                {{-- Compte --}}
                <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                    <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="true" class="ml-1 flex items-center gap-3 rounded-full p-1 pr-2 hover:bg-gray-100 dark:hover:bg-white/10">
                        <span class="sr-only">Mon compte</span>
                        @if($user?->photo)
                            <img src="{{ Storage::url($user->photo) }}" alt="" class="h-9 w-9 rounded-full object-cover">
                        @else
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-primary-600 text-sm font-semibold text-white" aria-hidden="true">{{ $initiale }}</span>
                        @endif
                        <span class="hidden min-w-0 text-left lg:block" aria-hidden="true">
                            <span class="block max-w-[10rem] truncate text-sm font-semibold text-gray-900 dark:text-white">{{ $user->name ?? 'Utilisateur' }}</span>
                            <span class="block max-w-[10rem] truncate text-xs text-gray-500 dark:text-gray-400">{{ $infoRole }}</span>
                        </span>
                        <svg class="hidden h-4 w-4 text-gray-400 sm:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="open" x-cloak @click.outside="open = false" role="menu"
                         class="absolute right-0 z-50 mt-2 w-60 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-lg dark:border-white/10 dark:bg-[#1b212b]">
                        <div class="border-b border-gray-100 px-4 py-3 dark:border-white/10">
                            <p class="truncate text-sm font-semibold text-gray-900 dark:text-white">{{ $user->name ?? 'Utilisateur' }}</p>
                            <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $user->email ?? $infoRole }}</p>
                        </div>
                        <div class="py-1">
                            @foreach([['Mon profil', 'profile.show'], ['Mot de passe et sécurité', 'profile.password'], ['Paramètres', 'settings.index']] as [$libelle, $route])
                                <a href="{{ route($route) }}" role="menuitem" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-white/5">{{ $libelle }}</a>
                            @endforeach
                        </div>
                        <div class="border-t border-gray-100 py-1 dark:border-white/10">
                            <button type="button" role="menuitem" @click="open = false; confirmOpen = true" class="block w-full px-4 py-2 text-left text-sm text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10">Se déconnecter</button>
                        </div>
                    </div>
                </div>
            </div>
        </header>
        </div>

        <main id="contenu" class="flex-1">
            {{-- En-tête de la page : fil d'Ariane, titre, explication et boutons --}}
            @if($aDesBoutons)
                <div class="px-4 pt-6 sm:px-6 lg:pl-1 lg:pr-4">{!! $enTete !!}</div>
            @elseif($estBandeau && ! $entete)
                {!! $enTete !!}
            @else
                @include('layouts.partials.barre-page', ['entete' => $entete ?? ['fil' => [], 'sousTitre' => null, 'actions' => []], 'titrePage' => $titrePage])
            @endif

            <div class="px-4 py-6 sm:px-6 lg:pl-1 lg:pr-4">
                @include('partials.mots-de-passe-provisoires')
                @include('plateforme._bandeau')

                @php
                    // Certaines pages affichent déjà le message : on ne le répète pas
                    $contenuPage = $__env->yieldContent('content');
                    $dejaAffiche = fn ($texte) => is_string($texte) && $texte !== '' && str_contains($contenuPage, e($texte));
                @endphp
                @if (session('success') && ! $dejaAffiche(session('success')))
                    <x-ui.alerte type="succes" fermable class="mb-6">{{ session('success') }}</x-ui.alerte>
                @endif
                @if (session('error') && ! $dejaAffiche(session('error')))
                    <x-ui.alerte type="erreur" fermable class="mb-6">{{ session('error') }}</x-ui.alerte>
                @endif
                @if ($errors->any() && ! collect($errors->all())->every($dejaAffiche))
                    <x-ui.alerte type="erreur" titre="Veuillez corriger les erreurs suivantes :" fermable class="mb-6">
                        <ul class="list-disc space-y-1 pl-5">
                            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    </x-ui.alerte>
                @endif

                @yield('content')
            </div>
        </main>

        <footer class="px-4 py-4 text-xs text-gray-500 dark:text-gray-400 sm:px-6 lg:pl-1 lg:pr-4">
            © {{ now()->year }} GEST'PARC
        </footer>
    </div>

    {{-- Confirmation de déconnexion --}}
    <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-[1000] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="titre-deconnexion">
        <div class="fixed inset-0 bg-gray-900/50" @click="confirmOpen = false" aria-hidden="true"></div>
        <div class="relative w-full max-w-sm rounded-xl border border-gray-200 bg-white p-6 shadow-xl dark:border-white/10 dark:bg-[#1b212b]">
            <h2 id="titre-deconnexion" class="text-base font-semibold text-gray-900 dark:text-white">Se déconnecter ?</h2>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">Vous devrez saisir à nouveau votre identifiant et votre mot de passe.</p>
            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" @click="confirmOpen = false" class="{{ \App\Support\Ui::bouton('secondaire') }}">Annuler</button>
                <button type="button" @click="document.getElementById('logout-form').submit()" class="{{ \App\Support\Ui::bouton('danger') }}">Se déconnecter</button>
            </div>
        </div>
    </div>
</div>

@stack('scripts')
</body>
</html>
