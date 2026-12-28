{{--
    Planches de cartes scolaires (format carte bancaire, 85,6 × 54 mm).
    Modèle horizontal : 10 cartes par feuille A4 ; modèles verticaux : 9 cartes.
    Chaque planche de rectos est suivie de la planche des versos, colonnes inversées :
    imprimer en recto-verso avec retournement sur le bord long.
--}}
@php
    $vertical = \App\Support\FondCarte::vertical($modele);
    [$L, $H, $colonnes, $rangees] = $vertical ? [54, 85.6, 3, 3] : [85.6, 54, 2, 5];
    $gauche = (210 - $colonnes * $L) / 2;
    $haut = (297 - $rangees * $H) / 2;
    $position = fn (int $i, bool $verso) => [
        'x' => $gauche + ($verso ? $colonnes - 1 - $i % $colonnes : $i % $colonnes) * $L,
        'y' => $haut + intdiv($i, $colonnes) * $H,
    ];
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
    @include('cartes._style')
</style>
</head>
<body>
@foreach ($pages as $page)
    @foreach (['recto', 'verso'] as $face)
        <div class="page">
            @foreach ($page as $i => $carte)
                @php $p = $position($i, $face === 'verso'); @endphp
                <div class="carte" style="left: {{ $p['x'] }}mm; top: {{ $p['y'] }}mm;">
                    @if ($fonds[$face] ?? null)<img class="abs fond" src="{{ $fonds[$face] }}" alt="">@endif
                    @include('cartes.modeles.' . $modele, ['face' => $face])
                </div>
            @endforeach
        </div>
    @endforeach
@endforeach
</body>
</html>
