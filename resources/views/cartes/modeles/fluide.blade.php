{{-- Modèle « Fluide » (vertical, 54 × 85,6 mm) : fond clair, formes fluides dans les coins. --}}
@php $S = \Illuminate\Support\Str::class; @endphp
@if ($face === 'style')
    .fl-ecole { font-size: 5.8pt; font-weight: bold; }
    .fl-titre { font-size: 4.3pt; letter-spacing: 0.5mm; }
    .fl-nom { font-size: 8.6pt; font-weight: bold; color: {{ $fonce }}; }
    .fl-prenom { font-size: 7pt; color: #374151; }
    .fl-liste { border-collapse: collapse; width: 34mm; }
    .fl-liste td { padding: 0.5mm 0; vertical-align: bottom; }
    .fl-texte { font-size: 5pt; line-height: 1.4; color: #374151; }
@elseif ($face === 'recto')
    <div class="abs blanc fl-ecole" style="left: 4mm; top: 2.2mm; width: 46mm;">{{ $S::limit($ecole->nom, 42) }}</div>
    <div class="abs blanc fl-titre" style="left: 4mm; top: 5.4mm;">CARTE SCOLAIRE</div>
    @include('cartes.modeles._photo', ['x' => 14, 'y' => 17, 'd' => 26])

    <div class="abs centre fl-nom" style="left: 3mm; top: 46mm; width: 48mm;">{{ $S::limit($carte['nom'], 24) }}</div>
    <div class="abs centre fl-prenom" style="left: 3mm; top: 50mm; width: 48mm;">{{ $S::limit($carte['prenom'], 30) }}</div>

    <div class="abs" style="left: 10mm; top: 54.8mm;">
        <table class="fl-liste">
            <tr><td class="lib">Matricule</td><td class="val" style="text-align: right;">{{ $carte['matricule'] }}</td></tr>
            <tr><td class="lib">Classe</td><td class="val" style="text-align: right;">{{ $S::limit($carte['classe'] ?? '—', 14) }}</td></tr>
            <tr><td class="lib">Né(e) le</td><td class="val" style="text-align: right;">{{ $carte['naissance'] ?? '—' }}</td></tr>
        </table>
    </div>

    <div class="abs centre" style="left: 8mm; top: 69mm; width: 38mm;"><span class="lib">Valable</span> <span class="val" style="color: {{ $c1 }};">{{ $annee->nom }}</span></div>
@else
    @if ($logo)<div class="abs centre" style="left: 22mm; top: 11mm; width: 10mm; height: 10mm;"><img src="{{ $logo }}" alt="" style="width: 10mm; height: 10mm;"></div>@endif
    <div class="abs centre fl-ecole" style="left: 5mm; top: {{ $logo ? 22.5 : 14 }}mm; width: 44mm; color: {{ $c1 }}; font-size: 6.2pt; line-height: 1.2;">{{ $S::limit($ecole->nom, 60) }}</div>
    <div class="abs centre fl-texte" style="left: 5mm; top: {{ $logo ? 29.4 : 21 }}mm; width: 44mm;">
        @if ($ecole->adresse){{ $S::limit($ecole->adresse, 50) }}<br>@endif
        @if ($lieu){{ $S::limit($lieu, 50) }}<br>@endif
        @if ($ecole->telephone)Tél. {{ $ecole->telephone }}@endif
    </div>
    <div class="abs centre fl-texte" style="left: 5mm; top: 40mm; width: 44mm; font-style: italic;">Carte personnelle. En cas de perte, merci de la rapporter à l'école.</div>

    <div class="abs" style="left: 7mm; top: 47mm; width: 19mm; height: 19mm;"><img src="{{ $carte['qr'] }}" alt="" style="width: 19mm; height: 19mm;"></div>
    <div class="abs centre lib" style="left: 5mm; top: 66.4mm; width: 23mm; text-transform: none; letter-spacing: 0;">Scannez pour vérifier</div>
    @include('cartes.modeles._signature', ['x' => 29, 'y' => 47.5, 'l' => 19, 'h' => 15, 'fondSignature' => '#ffffff'])

    <div class="abs fl-texte" style="left: 5mm; top: 74mm; width: 30mm;">{{ $carte['matricule'] }} · {{ $annee->nom }}</div>
@endif
