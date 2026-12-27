{{-- Jauge en demi-cercle : <x-ui.jauge :valeur="62" libelle="encaissé" /> --}}
@props(['valeur' => 0, 'libelle' => null])
@php
    $v = max(0, min(100, (int) $valeur));
    $longueur = 125.66; // demi-cercle de rayon 40
@endphp
<div {{ $attributes->merge(['class' => 'relative mx-auto w-full max-w-[16rem]']) }} role="img" aria-label="{{ $v }} % {{ $libelle }}">
    <svg viewBox="0 0 100 56" class="w-full" aria-hidden="true">
        <path d="M10 50 A40 40 0 0 1 90 50" fill="none" stroke-width="12" stroke-linecap="round" class="stroke-gray-100 dark:stroke-white/10"/>
        <path d="M10 50 A40 40 0 0 1 90 50" fill="none" stroke-width="12" stroke-linecap="round" class="stroke-primary-600 dark:stroke-primary-400"
              stroke-dasharray="{{ $longueur }}" stroke-dashoffset="{{ round($longueur * (1 - $v / 100), 2) }}"/>
    </svg>
    <div class="absolute inset-x-0 bottom-0 text-center" aria-hidden="true">
        <p class="text-3xl font-semibold tracking-tight text-gray-900 dark:text-white">{{ $v }} %</p>
        @if($libelle)<p class="text-xs text-gray-500 dark:text-gray-400">{{ $libelle }}</p>@endif
    </div>
</div>
