{{-- Anneau (donut) avec sa légende :
     <x-ui.anneau :parts="[['Faits', 12, 'vert'], ['Manquants', 3, 'rouge']]" centre="15" legende="cours" /> --}}
@props(['parts' => [], 'centre' => null, 'legende' => null])
@php
    $teintes = [
        'primaire' => ['stroke-primary-600 dark:stroke-primary-400', 'bg-primary-600 dark:bg-primary-400'],
        'primaire-clair' => ['stroke-primary-300 dark:stroke-primary-700', 'bg-primary-300 dark:bg-primary-700'],
        'vert' => ['stroke-green-500', 'bg-green-500'],
        'orange' => ['stroke-amber-400', 'bg-amber-400'],
        'rouge' => ['stroke-red-500', 'bg-red-500'],
        'gris' => ['stroke-gray-300 dark:stroke-gray-600', 'bg-gray-300 dark:bg-gray-600'],
    ];
    $total = array_sum(array_map(fn ($p) => $p[1], $parts));
    $decalage = 25; // départ en haut
@endphp
<div {{ $attributes->merge(['class' => 'flex flex-col items-center gap-5']) }}>
    <div class="relative h-36 w-36 flex-shrink-0" role="img"
         aria-label="{{ collect($parts)->map(fn ($p) => $p[0] . ' : ' . $p[1])->implode(', ') }}">
        <svg viewBox="0 0 42 42" class="h-full w-full" aria-hidden="true">
            <circle cx="21" cy="21" r="15.915" fill="none" stroke-width="6" class="stroke-gray-100 dark:stroke-white/10"/>
            @if($total > 0)
                @foreach($parts as [$libelle, $valeur, $couleur])
                    @continue($valeur <= 0)
                    @php $part = $valeur / $total * 100; @endphp
                    <circle cx="21" cy="21" r="15.915" fill="none" stroke-width="6" class="{{ $teintes[$couleur][0] ?? $teintes['gris'][0] }}"
                            stroke-dasharray="{{ round($part, 3) }} {{ round(100 - $part, 3) }}" stroke-dashoffset="{{ round($decalage, 3) }}"/>
                    @php $decalage -= $part; @endphp
                @endforeach
            @endif
        </svg>
        <div class="absolute inset-0 flex flex-col items-center justify-center" aria-hidden="true">
            <span class="text-2xl font-semibold text-gray-900 dark:text-white">{{ $centre ?? $total }}</span>
            @if($legende)<span class="text-[11px] text-gray-500 dark:text-gray-400">{{ $legende }}</span>@endif
        </div>
    </div>
    <ul class="w-full min-w-0 flex-1 space-y-2 text-[13px]">
        @foreach($parts as [$libelle, $valeur, $couleur])
            <li class="flex items-center justify-between gap-3">
                <span class="flex min-w-0 items-center gap-2 text-gray-600 dark:text-gray-300"><span class="h-2.5 w-2.5 flex-shrink-0 rounded-full {{ $teintes[$couleur][1] ?? $teintes['gris'][1] }}"></span><span class="truncate">{{ $libelle }}</span></span>
                <span class="flex-shrink-0 font-medium text-gray-900 dark:text-white">{{ $valeur }}@if($total > 0)<span class="ml-1 text-xs font-normal text-gray-400">{{ round($valeur * 100 / $total) }} %</span>@endif</span>
            </li>
        @endforeach
    </ul>
</div>
