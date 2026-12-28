{{-- Courbe sans bibliothèque : <x-ui.courbe :donnees="['sept.' => 120000, 'oct.' => null]" :format="fn ($v) => $v . ' FCFA'" />
     Une valeur null (mois à venir) n'est pas tracée. libelles et infos (bulle au survol) remplacent les clés si besoin. --}}
@props(['donnees' => [], 'format' => null, 'hauteur' => 'h-44', 'actif' => null, 'libelles' => null, 'infos' => [], 'max' => null, 'seuil' => null])
@php
    $format ??= fn ($v) => $v;
    $libelles = $libelles ?: array_keys($donnees);
    $valeurs = array_values($donnees);
    $n = max(1, count($valeurs));
    $remplies = array_filter($valeurs, fn ($v) => $v !== null);
    $plafond = max([0, ...$remplies]);
    // Un plafond « rond » pour que l'axe se lise facilement
    if ($max) {
        $plafond = $max;
    } elseif ($plafond > 0) {
        $puissance = 10 ** floor(log10($plafond));
        $plafond = collect([1, 2, 2.5, 5, 10])->map(fn ($m) => $m * $puissance)->first(fn ($m) => $m >= $plafond);
    } else {
        $plafond = 1;
    }
    $x = fn ($i) => round(($i + 0.5) / $n * 100, 3);
    $y = fn ($v) => round(100 - $v / $plafond * 100, 3);
    $trace = '';
    $aire = '';
    $segment = [];
    $fermer = function () use (&$segment, &$aire) {
        if (count($segment) > 0) {
            $aire .= 'M' . $segment[0][0] . ' 100 L' . implode(' L', array_map(fn ($p) => $p[0] . ' ' . $p[1], $segment)) . ' L' . end($segment)[0] . ' 100 Z ';
        }
        $segment = [];
    };
    foreach ($valeurs as $i => $v) {
        if ($v === null) { $fermer(); continue; }
        $trace .= (count($segment) ? ' L' : ' M') . $x($i) . ' ' . $y($v);
        $segment[] = [$x($i), $y($v)];
    }
    $fermer();
@endphp
<div {{ $attributes->merge(['class' => 'flex gap-3']) }} role="img"
     aria-label="{{ collect(array_values($donnees))->map(fn ($v, $i) => ($infos[$i] ?? $libelles[$i]) . ' : ' . ($v === null ? 'à venir' : $format($v)))->implode(', ') }}">
    <div class="flex {{ $hauteur }} flex-shrink-0 flex-col justify-between text-right text-[11px] text-gray-400" aria-hidden="true">
        <span>{{ $format($plafond) }}</span><span>{{ $format($plafond / 2) }}</span><span>0</span>
    </div>
    <div class="min-w-0 flex-1" aria-hidden="true">
        <div class="relative {{ $hauteur }}">
            <div class="absolute inset-0 flex flex-col justify-between">
                @for($i = 0; $i < 3; $i++)<div class="border-t border-dashed border-gray-200 dark:border-white/10"></div>@endfor
            </div>
            @if($seuil !== null)
                <div class="absolute inset-x-0 border-t-2 border-dashed border-amber-400/80" style="top: {{ $y($seuil) }}%" title="Moyenne de passage"></div>
            @endif
            <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="absolute inset-0 h-full w-full overflow-visible">
                <path d="{{ $aire }}" class="fill-primary-500/15 dark:fill-primary-400/15"/>
                <path d="{{ $trace }}" fill="none" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" class="stroke-primary-600 dark:stroke-primary-400"/>
            </svg>
            @foreach($valeurs as $i => $v)
                @continue($v === null)
                <div class="group absolute -translate-x-1/2 -translate-y-1/2" style="left: {{ $x($i) }}%; top: {{ $y($v) }}%">
                    <div class="h-3 w-3 rounded-full border-2 border-white bg-primary-600 shadow dark:border-[#161b22] dark:bg-primary-400 {{ $actif === $i ? 'ring-4 ring-primary-200 dark:ring-primary-800' : '' }}"></div>
                    <div class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-2 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-gray-900 px-2 py-1 text-xs font-medium text-white group-hover:block">{{ $infos[$i] ?? $libelles[$i] }} : {{ $format($v) }}</div>
                </div>
            @endforeach
        </div>
        <div class="mt-2 grid text-center text-[11px] text-gray-500 dark:text-gray-400" style="grid-template-columns: repeat({{ $n }}, minmax(0, 1fr))">
            @foreach($libelles as $i => $l)<span class="truncate {{ $actif === $i ? 'font-semibold text-gray-900 dark:text-white' : '' }}">{{ $l }}</span>@endforeach
        </div>
    </div>
</div>
