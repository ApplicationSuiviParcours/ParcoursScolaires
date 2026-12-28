{{--
    Cartes pour une imprimante de cartes (PVC) : une page au format exact de la carte par face,
    dans l'ordre recto, verso, recto, verso… Le fond va jusqu'au bord.
--}}
@php
    $P = \App\Support\FondCarte::FOND_PERDU;
    [$L, $H] = \App\Support\FondCarte::vertical($modele) ? [54, 85.6] : [85.6, 54];
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Cartes scolaires</title>
<style>
    @page { margin: 0; }
    body { margin: 0; font-family: 'DejaVu Sans', sans-serif; color: #111827; }
    .page { position: relative; width: {{ $L }}mm; height: {{ $H }}mm; overflow: hidden; page-break-after: always; }
    .page:last-child { page-break-after: auto; }
    .page .carte { left: 0; top: 0; }
    @include('cartes._style')
</style>
</head>
<body>
@foreach ($cartes as $carte)
    @foreach (['recto', 'verso'] as $face)
        <div class="page">
            <div class="carte">
                <img class="abs fond" src="{{ $fonds[$face] }}" alt="">
                @include('cartes.modeles.' . $modele, ['face' => $face])
            </div>
        </div>
    @endforeach
@endforeach
</body>
</html>
