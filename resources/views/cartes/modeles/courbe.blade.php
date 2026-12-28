{{-- Modèle « Courbe » (vertical, 54 × 85,6 mm) : haut coloré découpé par une grande courbe, liste d'informations. --}}
@if ($face === 'style')
    .cb-titre { font-size: 4.8pt; letter-spacing: 0.5mm; }
    .cb-liste { border-collapse: collapse; width: 36mm; }
    .cb-liste td { padding: 0.6mm 0; vertical-align: bottom; }
@elseif ($face === 'recto')
    @if ($logo)@include('cartes.modeles._logo', ['x' => 4, 'y' => 3.5, 'd' => 8])@endif
    @include('cartes.modeles._ecole', ['x' => $logo ? 13.5 : 4, 'y' => 4.2, 'l' => $logo ? 37 : 46, 'classe' => 'blanc'])
    <div class="abs blanc cb-titre" style="left: {{ $logo ? 13.5 : 4 }}mm; top: 8.8mm;">CARTE SCOLAIRE</div>
    @include('cartes.modeles._photo', ['x' => 14, 'y' => 17, 'd' => 26])

    @include('cartes.modeles._nom', ['x' => 3, 'y' => 45.2, 'l' => 48, 'classe' => 'centre'])

    <div class="abs" style="left: 9mm; top: 54.2mm;">
        <table class="cb-liste">
            <tr><td class="lib">Matricule</td><td class="val" style="text-align: right;">{{ $carte['matricule'] }}</td></tr>
            <tr><td class="lib">Classe</td><td class="val" style="text-align: right;">{{ \Illuminate\Support\Str::limit($carte['classe'] ?? '—', 14) }}</td></tr>
            <tr><td class="lib">Né(e) le</td><td class="val" style="text-align: right;">{{ $carte['naissance'] ?? '—' }}</td></tr>
        </table>
    </div>

    <div class="abs centre" style="left: 4mm; top: 71.4mm; width: 46mm;"><span class="lib">Valable</span> <span class="val" style="color: {{ $c1 }};">{{ $annee->nom }}</span></div>
@else
    <div class="abs" style="left: 5mm; top: 5mm; width: 26mm;">
        <div class="val" style="color: {{ $fonce }};">CARTE SCOLAIRE</div>
        <div class="texte">{{ $annee->nom }}</div>
    </div>
    <div class="abs texte" style="left: 5mm; top: 13.4mm; width: 45mm;">
        <div>• Carte personnelle et non transférable.</div>
        <div>• En cas de perte, merci de la rapporter à l'école.</div>
    </div>

    <div class="abs" style="left: 5mm; top: 25mm; width: 20mm; height: 20mm;"><img src="{{ $carte['qr'] }}" alt="" style="width: 20mm; height: 20mm;"></div>
    <div class="abs centre mention" style="left: 2mm; top: 45.6mm; width: 26mm;">Scannez pour vérifier</div>
    @include('cartes.modeles._signature', ['x' => 28, 'y' => 25.6, 'l' => 21, 'h' => 10])
    <div class="abs centre" style="left: 28mm; top: 41mm; width: 21mm;"><div class="lib">Matricule</div><div class="val">{{ $carte['matricule'] }}</div>@include('cartes.modeles._numero')</div>

    @include('cartes.modeles._ecole', ['x' => 4, 'y' => 66, 'l' => 46, 'classe' => 'centre blanc'])
    @include('cartes.modeles._coordonnees', ['x' => 4, 'y' => 72, 'l' => 46, 'classe' => 'centre', 'style' => 'color: #ffffff;'])
@endif
