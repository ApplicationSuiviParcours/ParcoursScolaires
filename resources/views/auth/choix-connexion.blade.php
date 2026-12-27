<x-guest-layout>
    @include('layouts.partials.entete-invite', [
        'titre' => 'Se connecter',
        'texte' => 'Choisissez votre espace.',
        'icone' => 'M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1',
    ])

    @if ($errors->any())
        <x-ui.alerte type="erreur" class="mb-5">{{ $errors->first() }}</x-ui.alerte>
    @endif

    @php
        $espaces = [
            [route('login.enseignant'), 'Espace enseignant', 'Notes, absences, évaluations et emploi du temps', 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z'],
            [route('login.admin'), 'Administration', 'Direction, secrétariat, comptabilité et plateforme', 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
        ];
    @endphp
    <div class="space-y-3">
        @foreach ($espaces as [$lien, $titre, $texte, $icone])
            <a href="{{ $lien }}" class="group flex items-center gap-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm transition-colors dark:bg-white/5 hover:border-primary-300 hover:bg-primary-50/50 dark:border-white/10 dark:hover:border-primary-400/40 dark:hover:bg-primary-500/10">
                <span class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-700 dark:bg-primary-500/15 dark:text-primary-300">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icone }}"/></svg>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block font-semibold text-gray-900 dark:text-white">{{ $titre }}</span>
                    <span class="block text-sm text-gray-500 dark:text-gray-400">{{ $texte }}</span>
                </span>
                <svg class="h-5 w-5 flex-shrink-0 text-gray-400 transition-transform group-hover:translate-x-0.5 group-hover:text-primary-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </a>
        @endforeach
    </div>

    <p class="mt-6 border-t border-gray-100 pt-5 text-center text-xs text-gray-500 dark:border-white/10 dark:text-gray-400">
        Élève ou parent ? <a href="{{ route('application-mobile') }}" class="font-medium text-primary-700 hover:underline dark:text-primary-300">Votre espace est dans l'application mobile</a>
    </p>
</x-guest-layout>
