{{-- Modèle « Classique » (horizontal, 85,6 × 54 mm) : volet coloré à bord courbe, photo ronde sur le volet. --}}
@php $S = \Illuminate\Support\Str::class; @endphp
@if ($face === 'style')
    .cl-ecole { font-size: 6.2pt; font-weight: bold; line-height: 1.2; color: {{ $fonce }}; }
    .cl-titre { font-size: 4.4pt; letter-spacing: 0.6mm; color: {{ $c2 }}; }
    .cl-nom { font-size: 9.6pt; font-weight: bold; color: {{ $fonce }}; }
    .cl-prenom { font-size: 7.6pt; color: #374151; }
    .cl-texte { font-size: 5.2pt; line-height: 1.4; color: #374151; }
    .lib-blanc { font-size: 4.6pt; color: #ffffff; text-transform: uppercase; letter-spacing: 0.2mm; }
@elseif ($face === 'recto')
    @include('cartes.modeles._photo', ['x' => 6, 'y' => 10, 'd' => 20])
    <div class="abs centre" style="left: 2mm; top: 34.4mm; width: 28mm;"><div class="lib-blanc">Matricule</div><div class="val blanc">{{ $carte['matricule'] }}</div></div>

    @if ($logo)<div class="abs" style="left: 39mm; top: 3.4mm; width: 7mm; height: 7mm;"><img src="{{ $logo }}" alt="" style="width: 7mm; height: 7mm;"></div>@endif
    <div class="abs cl-ecole" style="left: {{ $logo ? 47.5 : 39 }}mm; top: 3.6mm; width: {{ $logo ? 28 : 36 }}mm;">{{ $S::limit($ecole->nom, 50) }}</div>
    <div class="abs cl-titre" style="left: {{ $logo ? 47.5 : 39 }}mm; top: 10.6mm;">CARTE SCOLAIRE</div>

    <div class="abs cl-nom" style="left: 39mm; top: 17.4mm; width: 44mm;">{{ $S::limit($carte['nom'], 22) }}</div>
    <div class="abs cl-prenom" style="left: 39mm; top: 22.4mm; width: 44mm;">{{ $S::limit($carte['prenom'], 28) }}</div>

    <div class="abs" style="left: 39mm; top: 30mm; width: 20mm;"><div class="lib">Classe</div><div class="val">{{ $S::limit($carte['classe'] ?? '—', 14) }}</div></div>
    <div class="abs" style="left: 60mm; top: 30mm; width: 22mm;"><div class="lib">Né(e) le</div><div class="val">{{ $carte['naissance'] ?? '—' }}</div></div>

    <div class="abs" style="left: 39mm; top: 44.6mm; width: 30mm;"><div class="lib">Valable</div><div class="val" style="color: {{ $c1 }};">{{ $annee->nom }}</div></div>
@else
    @if ($logo)<div class="abs" style="left: 4mm; top: 4mm; width: 7mm; height: 7mm;"><img src="{{ $logo }}" alt="" style="width: 7mm; height: 7mm;"></div>@endif
    <div class="abs cl-ecole" style="left: {{ $logo ? 12.5 : 4 }}mm; top: 4.2mm; width: {{ $logo ? 38 : 46 }}mm;">{{ $S::limit($ecole->nom, 60) }}</div>
    <div class="abs cl-texte" style="left: 4mm; top: 14.6mm; width: 47mm;">
        @if ($ecole->adresse){{ $S::limit($ecole->adresse, 55) }}<br>@endif
        @if ($lieu){{ $S::limit($lieu, 55) }}<br>@endif
        @if ($ecole->telephone)Tél. {{ $ecole->telephone }}@endif
    </div>
    <div class="abs cl-texte" style="left: 4mm; top: 26mm; width: 47mm; font-style: italic;">Carte personnelle. En cas de perte, merci de la rapporter à l'école.</div>

    @include('cartes.modeles._signature', ['x' => 4, 'y' => 35, 'l' => 28, 'h' => 15, 'fondSignature' => '#ffffff'])
    <div class="abs" style="left: 34.5mm; top: 41mm; width: 19mm;"><div class="lib">Matricule</div><div class="val">{{ $carte['matricule'] }}</div></div>

    <div class="abs" style="left: 63.2mm; top: 7mm; width: 19.5mm; height: 19.5mm;"><img src="{{ $carte['qr'] }}" alt="" style="width: 19.5mm; height: 19.5mm;"></div>
    <div class="abs centre lib-blanc" style="left: 60mm; top: 28mm; width: 26mm; text-transform: none; letter-spacing: 0;">Scannez pour vérifier</div>
    <div class="abs centre" style="left: 60mm; top: 38mm; width: 26mm;"><div class="lib-blanc">Valable</div><div class="val blanc">{{ $annee->nom }}</div></div>
@endif
