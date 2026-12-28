{{-- Barres horizontales : <x-ui.lignes :donnees="['CE1 A' => 12.4]" :max="20" :seuil="10" :format="fn ($v) => $v . ' / 20'" />
     Sous le seuil, la barre passe en orange ; le trait marque le seuil. --}}
@props(['donnees' => [], 'max' => null, 'seuil' => null, 'format' => null])
@php
    $format ??= fn ($v) => $v;
    $max = $max ?: max([1, ...array_values($donnees)]);
@endphp
<div {{ $attributes->merge(['class' => 'space-y-3']) }}>
    @foreach($donnees as $libelle => $valeur)
        @php $sous = $seuil !== null && $valeur < $seuil; @endphp
        <div>
            <div class="flex justify-between gap-3 text-sm">
                <span class="truncate text-gray-700 dark:text-gray-300">{{ $libelle }}</span>
                <span class="flex-shrink-0 font-medium {{ $sous ? 'text-amber-700 dark:text-amber-400' : 'text-gray-900 dark:text-white' }}">{{ $format($valeur) }}</span>
            </div>
            <div class="relative mt-1 h-2 rounded-full bg-gray-100 dark:bg-white/10" aria-hidden="true">
                <div class="h-2 rounded-full {{ $sous ? 'bg-amber-400' : 'bg-primary-500 dark:bg-primary-400' }}" style="width: {{ max(2, min(100, round(100 * $valeur / $max))) }}%"></div>
                @if($seuil !== null)
                    <div class="absolute -top-0.5 h-3 w-0.5 rounded bg-gray-500 dark:bg-gray-300" style="left: {{ round(100 * $seuil / $max, 2) }}%"></div>
                @endif
            </div>
        </div>
    @endforeach
</div>
