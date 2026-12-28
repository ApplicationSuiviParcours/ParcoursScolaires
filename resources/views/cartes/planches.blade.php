{{--
    Planches A4 de cartes scolaires à découper (format carte bancaire, 85,6 × 54 mm).
    Modèle horizontal : 8 cartes par feuille ; modèles verticaux : 9 cartes.
    Chaque carte a un fond perdu de {{ $P }} mm : couper sur les repères, pas sur le bord du fond.
    Chaque planche de rectos est suivie de la planche des versos, colonnes inversées :
    imprimer en recto-verso avec retournement sur le bord long.
--}}
@php
    $vertical = \App\Support\FondCarte::vertical($modele);
    $P = \App\Support\FondCarte::FOND_PERDU;
    [$L, $H, $colonnes, $rangees] = $vertical ? [54, 85.6, 3, 3] : [85.6, 54, 2, 4];
    $caseL = $L + 2 * $P; $caseH = $H + 2 * $P;
    $gauche = (210 - $colonnes * $caseL) / 2;
    $haut = (297 - $rangees * $caseH) / 2;
    $position = fn (int $i, bool $verso) => [
        'x' => $gauche + ($verso ? $colonnes - 1 - $i % $colonnes : $i % $colonnes) * $caseL,
        'y' => $haut + intdiv($i, $colonnes) * $caseH,
    ];
    // Repères de coupe, dans les marges de la feuille, en face de chaque bord de carte
    $coupesX = collect(range(0, $colonnes - 1))->flatMap(fn ($c) => [$gauche + $c * $caseL + $P, $gauche + $c * $caseL + $P + $L]);
    $coupesY = collect(range(0, $rangees - 1))->flatMap(fn ($r) => [$haut + $r * $caseH + $P, $haut + $r * $caseH + $P + $H]);
    $repere = 4; $ecart = 1.5;
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Cartes scolaires</title>
<style>
    @page { margin: 0; }
    body { margin: 0; font-family: 'DejaVu Sans', sans-serif; color: #111827; }
    .page { position: relative; width: 210mm; height: 297mm; page-break-after: always; overflow: hidden; }
    .page:last-child { page-break-after: auto; }
    .case { position: absolute; width: {{ $caseL }}mm; height: {{ $caseH }}mm; overflow: hidden; }
    .case .carte { left: {{ $P }}mm; top: {{ $P }}mm; }
    .trait { position: absolute; background: #6b7280; }
    @include('cartes._style')
</style>
</head>
<body>
@foreach ($pages as $page)
    @foreach (['recto', 'verso'] as $face)
        <div class="page">
            @foreach ($page as $i => $carte)
                @php $p = $position($i, $face === 'verso'); @endphp
                <div class="case" style="left: {{ $p['x'] }}mm; top: {{ $p['y'] }}mm;">
                    <div class="carte">
                        <img class="abs fond" src="{{ $fonds[$face] }}" alt="">
                        @include('cartes.modeles.' . $modele, ['face' => $face])
                    </div>
                </div>
            @endforeach

            @if ($face === 'recto')
                @foreach ($coupesX as $x)
                    <div class="trait" style="left: {{ $x - 0.08 }}mm; top: {{ $haut - $ecart - $repere }}mm; width: 0.16mm; height: {{ $repere }}mm;"></div>
                    <div class="trait" style="left: {{ $x - 0.08 }}mm; top: {{ 297 - $haut + $ecart }}mm; width: 0.16mm; height: {{ $repere }}mm;"></div>
                @endforeach
                @foreach ($coupesY as $y)
                    <div class="trait" style="top: {{ $y - 0.08 }}mm; left: {{ $gauche - $ecart - $repere }}mm; height: 0.16mm; width: {{ $repere }}mm;"></div>
                    <div class="trait" style="top: {{ $y - 0.08 }}mm; left: {{ 210 - $gauche + $ecart }}mm; height: 0.16mm; width: {{ $repere }}mm;"></div>
                @endforeach
            @endif
        </div>
    @endforeach
@endforeach
</body>
</html>
