{{-- Modèle « Classique » (horizontal, 85,6 × 54 mm) : volet coloré à bord courbe, photo ronde sur le volet. --}}
@if ($face === 'style')
    .cl-titre { font-size: 4.8pt; letter-spacing: 0.6mm; color: {{ $c2 }}; }
@elseif ($face === 'recto')
    @include('cartes.modeles._photo', ['x' => 6, 'y' => 10, 'd' => 20])
    <div class="abs centre" style="left: 2mm; top: 34.4mm; width: 28mm;"><div class="lib-blanc">Matricule</div><div class="val blanc">{{ $carte['matricule'] }}</div></div>

    @if ($logo)<div class="abs" style="left: 39mm; top: 3.6mm; width: 7mm; height: 7mm;"><img src="{{ $logo }}" alt="" style="width: 7mm; height: 7mm;"></div>@endif
    @include('cartes.modeles._ecole', ['x' => $logo ? 47.5 : 39, 'y' => 4, 'l' => $logo ? 34 : 42, 'style' => "color: $fonce;"])
    <div class="abs cl-titre" style="left: {{ $logo ? 47.5 : 39 }}mm; top: 8.6mm;">CARTE SCOLAIRE</div>

    @include('cartes.modeles._nom', ['x' => 39, 'y' => 16.6, 'l' => 43, 'max' => 9.6])

    <div class="abs" style="left: 39mm; top: 29.6mm; width: 20mm;"><div class="lib">Classe</div><div class="val">{{ \Illuminate\Support\Str::limit($carte['classe'] ?? '—', 14) }}</div></div>
    <div class="abs" style="left: 60mm; top: 29.6mm; width: 22mm;"><div class="lib">Né(e) le</div><div class="val">{{ $carte['naissance'] ?? '—' }}</div></div>

    <div class="abs" style="left: 39mm; top: 43.8mm; width: 30mm;"><div class="lib">Valable</div><div class="val" style="color: {{ $c1 }};">{{ $annee->nom }}</div></div>
@else
    @if ($logo)<div class="abs" style="left: 4mm; top: 4mm; width: 7mm; height: 7mm;"><img src="{{ $logo }}" alt="" style="width: 7mm; height: 7mm;"></div>@endif
    @include('cartes.modeles._ecole', ['x' => $logo ? 12.5 : 4, 'y' => $logo ? 5.6 : 4.4, 'l' => $logo ? 39 : 48, 'style' => "color: $fonce;"])
    @include('cartes.modeles._coordonnees', ['x' => 4, 'y' => 13.6, 'l' => 48])
    <div class="abs texte" style="left: 4mm; top: 25mm; width: 48mm; font-style: italic;">Carte personnelle. En cas de perte, merci de la rapporter à l'école.</div>

    @include('cartes.modeles._signature', ['x' => 4, 'y' => 35, 'l' => 28, 'h' => 11])
    <div class="abs" style="left: 35mm; top: 41.6mm; width: 19mm;"><div class="lib">Matricule</div><div class="val">{{ $carte['matricule'] }}</div>@include('cartes.modeles._numero')</div>

    <div class="abs" style="left: 63mm; top: 6.5mm; width: 20mm; height: 20mm;"><img src="{{ $carte['qr'] }}" alt="" style="width: 20mm; height: 20mm;"></div>
    <div class="abs centre mention" style="left: 59.6mm; top: 27.6mm; width: 27mm; color: #ffffff;">Scannez pour vérifier</div>
    <div class="abs centre" style="left: 59.6mm; top: 38mm; width: 27mm;"><div class="lib-blanc">Valable</div><div class="val blanc">{{ $annee->nom }}</div></div>
@endif
