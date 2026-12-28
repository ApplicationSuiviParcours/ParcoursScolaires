{{-- Aperçu d'une carte (exemple fictif), affiché dans les réglages de l'établissement. --}}
@php
    $vertical = \App\Support\FondCarte::vertical($modele);
    [$L, $H] = $vertical ? [54, 85.6] : [85.6, 54];
    $P = \App\Support\FondCarte::FOND_PERDU;
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="robots" content="noindex">
<title>Aperçu de la carte scolaire</title>
<style>
    html, body { margin: 0; background: transparent; }
    body { font-family: 'DejaVu Sans', 'Verdana', sans-serif; color: #111827; }
    .faces { display: flex; flex-wrap: wrap; justify-content: center; gap: 24px; padding: 12px; zoom: 1.2; }
    .face { text-align: center; }
    .face p { margin: 0 0 6px; font-size: 11px; color: #6b7280; }
    .faces .carte { position: relative; overflow: hidden; text-align: left; box-shadow: 0 4px 14px rgba(17, 24, 39, 0.14); outline: none; }
    @media (max-width: 520px) { .faces { zoom: 0.72; gap: 14px; padding: 8px; } }
    @include('cartes._style')
</style>
</head>
<body>
<div class="faces">
    @foreach (['recto' => 'Recto', 'verso' => 'Verso'] as $face => $titre)
        <div class="face">
            <p>{{ $titre }}</p>
            <div class="carte">
                <img class="abs fond" src="{{ $fonds[$face] }}" alt="">
                @include('cartes.modeles.' . $modele, ['face' => $face])
            </div>
        </div>
    @endforeach
</div>
</body>
</html>
