{{-- Carte de chiffre : <x-ui.stat libelle="Élèves inscrits" valeur="412" aide="+12 depuis la rentrée" :lien="url" accent /> --}}
@props(['libelle', 'valeur', 'aide' => null, 'lien' => null, 'accent' => false, 'ton' => null])
@php
    // ton : couleur du petit texte d'aide (vert = bon, rouge = à surveiller)
    $tonAide = ['bon' => 'text-green-700 dark:text-green-400', 'alerte' => 'text-red-700 dark:text-red-400', 'attention' => 'text-amber-700 dark:text-amber-400'][$ton] ?? null;
@endphp
<div {{ $attributes->merge(['class' => 'relative flex min-w-0 flex-col rounded-2xl p-4 sm:p-5 ' . ($accent
        ? 'bg-gradient-to-br from-primary-600 to-primary-800 text-white shadow-md shadow-primary-900/10 dark:from-primary-600 dark:to-primary-900'
        : 'border border-gray-200/70 bg-white shadow-sm dark:border-white/10 dark:bg-[#161b22]')]) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-medium {{ $accent ? 'text-white/90' : 'text-gray-700 dark:text-gray-300' }}">{{ $libelle }}</p>
        @if($lien)
            <a href="{{ $lien }}" class="-m-1 flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full after:absolute after:inset-0 after:rounded-2xl {{ $accent ? 'bg-white text-primary-700 dark:bg-white dark:text-primary-700' : 'border border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-white/20 dark:text-gray-200' }}">
                <span class="sr-only">Voir le détail : {{ $libelle }}</span>
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M17 7H8M17 7v9"/></svg>
            </a>
        @endif
    </div>
    <p class="mt-3 truncate text-2xl font-semibold tracking-tight sm:text-4xl {{ $accent ? 'text-white' : 'text-gray-900 dark:text-white' }}">{{ $valeur }}</p>
    @if($aide || trim($slot))
        <p class="mt-2 text-xs font-medium {{ $accent ? 'text-white/80' : ($tonAide ?? 'text-gray-500 dark:text-gray-400') }}">{{ $aide }}{{ $slot }}</p>
    @endif
</div>
