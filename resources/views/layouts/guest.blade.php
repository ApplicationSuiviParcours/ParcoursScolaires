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

<body class="min-h-screen bg-gray-100 font-sans text-gray-900 antialiased dark:bg-[#0a0d12] dark:text-gray-100">
    <div class="flex min-h-screen p-3 sm:p-4">

        {{-- Panneau de présentation (grand écran) --}}
        <aside class="relative hidden w-[44%] max-w-xl flex-col justify-between overflow-hidden rounded-3xl bg-gradient-to-br from-primary-600 to-primary-900 p-10 text-white lg:flex">
            <div aria-hidden="true" class="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full bg-white/10"></div>
            <div aria-hidden="true" class="pointer-events-none absolute -bottom-32 -left-20 h-96 w-96 rounded-full bg-white/5"></div>

            <a href="/" data-logo class="relative flex items-center gap-3">
                <img src="{{ asset('image_icon/android-icon-144x144.png') }}" alt="" class="h-11 w-11 rounded-xl bg-white/15 object-contain p-1">
                <span class="text-xl font-bold tracking-tight">GEST'PARC</span>
            </a>

            <div class="relative">
                <h2 class="max-w-sm text-3xl font-semibold leading-tight">La gestion de l'école et le parcours de chaque élève, au même endroit.</h2>
                <ul class="mt-8 space-y-4 text-sm text-white/85">
                    @foreach ([
                        'Inscriptions, classes, emplois du temps et absences',
                        'Notes, bulletins et décisions de fin d\'année',
                        'Paiements suivis et reçus imprimables',
                    ] as $point)
                        <li class="flex items-start gap-3">
                            <span class="mt-0.5 flex h-5 w-5 flex-shrink-0 items-center justify-center rounded-full bg-white/20">
                                <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            </span>
                            {{ $point }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <p class="relative text-xs text-white/60">&copy; {{ date('Y') }} GEST'PARC</p>
        </aside>

        {{-- Formulaire --}}
        <main class="flex flex-1 flex-col">
            <div class="flex items-center justify-between px-2 py-1 sm:px-4">
                <a href="/" data-logo class="flex items-center gap-2 lg:invisible">
                    <img src="{{ asset('image_icon/android-icon-144x144.png') }}" alt="" class="h-9 w-9 rounded-xl object-contain">
                    <span class="font-bold tracking-tight">GEST'PARC</span>
                </a>
                @include('layouts.partials.choix-theme')
            </div>

            <div class="flex flex-1 items-center justify-center px-1 py-8 sm:px-6">
                <div class="w-full max-w-md rounded-3xl border border-gray-200 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-gray-900 sm:p-8">
                    {{ $slot }}
                </div>
            </div>

            <p class="pb-2 text-center text-xs text-gray-500 lg:hidden">&copy; {{ date('Y') }} GEST'PARC. Tous droits réservés.</p>
        </main>
    </div>

    {{-- Accès réservé : triple-clic sur le logo --}}
    <script>
        (function () {
            var clics = 0, minuteur = null;
            document.querySelectorAll('[data-logo]').forEach(function (lien) {
                lien.addEventListener('click', function (e) {
                    e.preventDefault();
                    clics++;
                    if (clics === 1) { minuteur = setTimeout(function () { clics = 0; }, 800); }
                    if (clics >= 3) { clearTimeout(minuteur); clics = 0; window.location.href = '{{ route("login.admin") }}'; }
                });
            });
        })();
    </script>

    @stack('scripts')
</body>

</html>
