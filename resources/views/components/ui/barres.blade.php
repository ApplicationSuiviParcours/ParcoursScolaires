{{-- Graphique en barres, sans bibliothèque :
     <x-ui.barres :donnees="['Lun' => 96, 'Mar' => 91]" suffixe=" %" :max="100" :actif="2" />
     couleurs : une classe de fond par barre (par position), pour colorer certaines barres autrement. --}}
@props(['donnees' => [], 'max' => null, 'suffixe' => '', 'actif' => null, 'hauteur' => 'h-40', 'couleurs' => []])
@php
    $valeurs = array_values($donnees);
    $max = $max ?: max([1, ...array_map('floatval', $valeurs)]);
@endphp
<div {{ $attributes->merge(['class' => 'flex items-end gap-2 sm:gap-3']) }} role="img"
     aria-label="{{ collect($donnees)->map(fn ($v, $k) => "$k : $v$suffixe")->implode(', ') }}">
    @foreach($donnees as $libelle => $valeur)
        @php
            $part = $max > 0 ? max(0, min(1, $valeur / $max)) : 0;
            $estActif = $actif === $loop->index;
            $vide = $valeur === null;
        @endphp
        <div class="flex min-w-0 flex-1 flex-col items-center gap-2" aria-hidden="true">
            <span class="whitespace-nowrap text-[11px] font-medium {{ $estActif ? 'text-primary-700 dark:text-primary-200' : 'text-gray-500 dark:text-gray-400' }}">{{ $vide ? '–' : $valeur . $suffixe }}</span>
            <div class="relative flex w-full max-w-[3rem] items-end {{ $hauteur }}">
                <div class="absolute inset-0 rounded-full bg-gray-100 dark:bg-white/5"></div>
                <div class="relative w-full rounded-full {{ $couleurs[$loop->index] ?? ($estActif ? 'bg-primary-700 dark:bg-primary-400' : 'bg-primary-500/80 dark:bg-primary-500/70') }}"
                     style="height: {{ $vide || $valeur <= 0 ? 0 : max(8, round($part * 100)) }}%"></div>
            </div>
            <span class="truncate text-xs {{ $estActif ? 'font-semibold text-gray-900 dark:text-white' : 'text-gray-500 dark:text-gray-400' }}">{{ $libelle }}</span>
        </div>
    @endforeach
</div>
