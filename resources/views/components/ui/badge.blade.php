{{-- Pastille d'état : <x-ui.badge couleur="vert|rouge|orange|gris|primaire">Payé</x-ui.badge> --}}
@props(['couleur' => 'gris'])
@php
    $styles = [
        'vert' => 'border-green-200 bg-green-50 text-green-700',
        'rouge' => 'border-red-200 bg-red-50 text-red-700',
        'orange' => 'border-amber-200 bg-amber-50 text-amber-800',
        'primaire' => 'border-primary-200 bg-primary-50 text-primary-700',
        'gris' => 'border-gray-200 bg-gray-50 text-gray-700',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center whitespace-nowrap rounded-md border px-2 py-0.5 text-xs font-medium ' . ($styles[$couleur] ?? $styles['gris'])]) }}>{{ $slot }}</span>
