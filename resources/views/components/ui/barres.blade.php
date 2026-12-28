{{-- Graphique en barres, sans bibliothèque :
     <x-ui.barres :donnees="['Lun' => 96, 'Mar' => 91]" suffixe=" %" :max="100" :actif="2" />
     Barres fines posées sur une ligne de base ; la valeur s'affiche au survol,
     et seulement pour la barre du jour et la plus haute, pour rester lisible.
     couleurs : une classe de fond par barre (par position), pour colorer certaines barres autrement. --}}
@props(['donnees' => [], 'max' => null, 'suffixe' => '', 'actif' => null, 'hauteur' => 'h-40', 'couleurs' => []])
@php
    $valeurs = array_values($donnees);
    $max = $max ?: max([1, ...array_map('floatval', $valeurs)]);
    $plusHaute = collect($valeurs)->filter(fn ($v) => $v !== null && $v > 0)->sortDesc()->keys()->first();
@endphp
<div {{ $attributes->merge(['class' => 'flex items-end gap-1.5 border-b border-gray-200 dark:border-white/10 sm:gap-2.5']) }} role="img"
     aria-label="{{ collect($donnees)->map(fn ($v, $k) => "$k : " . ($v === null ? 'à venir' : $v . $suffixe))->implode(', ') }}">
    @foreach($donnees as $libelle => $valeur)
        @php
            $part = $max > 0 ? max(0, min(1, $valeur / $max)) : 0;
            $estActif = $actif === $loop->index;
            $vide = $valeur === null;
            $montrer = ! $vide && ($estActif || $loop->index === $plusHaute);
        @endphp
        <div class="group relative flex {{ $hauteur }} min-w-0 flex-1 flex-col items-center justify-end" aria-hidden="true">
            <span class="mb-1 whitespace-nowrap text-[11px] font-medium text-gray-700 dark:text-gray-300 {{ $montrer ? '' : 'invisible group-hover:visible' }}">{{ $vide ? '' : $valeur . $suffixe }}</span>
            <div class="w-full max-w-[2rem] rounded-t {{ $couleurs[$loop->index] ?? ($estActif ? 'bg-primary-700 dark:bg-primary-300' : 'bg-primary-500 dark:bg-primary-400/80') }} group-hover:opacity-80"
                 style="height: {{ $vide || $valeur <= 0 ? 0 : max(3, round($part * 85)) }}%"></div>
        </div>
    @endforeach
</div>
<div class="mt-1.5 flex gap-1.5 sm:gap-2.5" aria-hidden="true">
    @foreach($donnees as $libelle => $valeur)
        <span class="min-w-0 flex-1 truncate text-center text-[11px] {{ $actif === $loop->index ? 'font-semibold text-gray-900 dark:text-white' : 'text-gray-500 dark:text-gray-400' }}">{{ $libelle }}</span>
    @endforeach
</div>
