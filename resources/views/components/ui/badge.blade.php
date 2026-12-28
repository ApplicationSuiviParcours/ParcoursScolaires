{{-- Pastille d'état : <x-ui.badge couleur="vert|rouge|orange|gris|primaire">Payé</x-ui.badge> --}}
@props(['couleur' => 'gris'])
@php
    $styles = [
        'vert' => 'border-green-200 bg-green-50 text-green-700 dark:border-green-500/20 dark:bg-green-500/10 dark:text-green-400',
        'rouge' => 'border-red-200 bg-red-50 text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-400',
        'orange' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-400',
        'primaire' => 'border-primary-200 bg-primary-50 text-primary-700 dark:border-primary-500/20 dark:bg-primary-500/10 dark:text-primary-300',
        'gris' => 'border-gray-200 bg-gray-50 text-gray-700 dark:border-white/10 dark:bg-white/5 dark:text-gray-300',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center whitespace-nowrap rounded-md border px-2 py-0.5 text-xs font-medium ' . ($styles[$couleur] ?? $styles['gris'])]) }}>{{ $slot }}</span>
