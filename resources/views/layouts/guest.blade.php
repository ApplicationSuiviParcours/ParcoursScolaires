<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'GEST\'PARC') }}</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('image_icon/favicon-32x32.png') }}">

    @include('layouts.partials.tete')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen font-sans text-gray-900 antialiased dark:text-gray-100">
    {{-- Fond : dégradé de la couleur de l'école et grands cercles doux --}}
    <div class="relative flex min-h-screen flex-col overflow-hidden bg-gradient-to-br from-primary-600 via-primary-500 to-primary-300 dark:from-primary-950 dark:via-[#0d1320] dark:to-[#0a0d12]">
        <div aria-hidden="true" class="pointer-events-none absolute -left-32 bottom-[-10rem] h-[28rem] w-[28rem] rounded-full bg-white/10 dark:bg-primary-500/10"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -right-24 top-16 h-80 w-80 rounded-full bg-white/10 dark:bg-primary-500/10"></div>
        <div aria-hidden="true" class="pointer-events-none absolute left-[12%] top-[38%] hidden h-24 w-24 rounded-full bg-white/10 dark:bg-primary-500/10 md:block"></div>

        <header class="relative z-10 flex items-center justify-end px-4 py-4 sm:px-8">
            <div class="rounded-full bg-white/90 dark:bg-gray-900/80">
                @include('layouts.partials.choix-theme')
            </div>
        </header>

        <main class="relative z-10 flex flex-1 items-center justify-center px-4 pb-10 pt-2 sm:px-6">
            <div class="relative w-full max-w-lg overflow-hidden rounded-3xl bg-gray-50 shadow-2xl shadow-primary-900/20 dark:bg-gray-900 dark:shadow-black/40">
                {{-- Cercles décoratifs dans la carte --}}
                <div aria-hidden="true" class="pointer-events-none absolute -right-20 -top-16 h-56 w-56 rounded-full bg-primary-100/70 dark:bg-primary-500/10"></div>
                <div aria-hidden="true" class="pointer-events-none absolute -bottom-24 -left-24 h-56 w-56 rounded-full bg-primary-100/70 dark:bg-primary-500/10"></div>

                <div class="relative px-6 py-10 sm:px-14 sm:py-12">
                    {{-- Logo et nom, en tête du formulaire --}}
                    <div class="mb-6 flex select-none flex-col items-center gap-2">
                        <img src="{{ asset('image_icon/android-icon-144x144.png') }}" alt="" class="h-16 w-16 rounded-2xl bg-white object-contain p-1 shadow-md shadow-primary-900/10 dark:bg-white/10">
                        <span class="text-base font-bold tracking-tight text-gray-900 dark:text-white">GEST'PARC</span>
                    </div>
                    {{ $slot }}
                </div>
            </div>
        </main>

        <footer class="relative z-10 pb-5 text-center text-xs text-white/75 dark:text-gray-500">
            &copy; {{ date('Y') }} GEST'PARC. Tous droits réservés.
        </footer>
    </div>

    @stack('scripts')
</body>

</html>
