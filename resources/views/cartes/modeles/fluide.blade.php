{{-- Modèle « Fluide » (vertical, 54 × 85,6 mm) : fond clair, formes fluides dans les coins. --}}
@if ($face === 'style')
    .fl-titre { font-size: 4.8pt; letter-spacing: 0.5mm; }
    .fl-liste { border-collapse: collapse; width: 34mm; }
    .fl-liste td { padding: 0.6mm 0; vertical-align: bottom; }
@elseif ($face === 'recto')
    @include('cartes.modeles._ecole', ['x' => 5, 'y' => 3.4, 'l' => 44, 'max' => 6.2, 'classe' => 'blanc'])
    <div class="abs blanc fl-titre" style="left: 5mm; top: 7.8mm;">CARTE SCOLAIRE</div>
    @include('cartes.modeles._photo', ['x' => 14, 'y' => 17, 'd' => 26])

    @include('cartes.modeles._nom', ['x' => 3, 'y' => 45.6, 'l' => 48, 'classe' => 'centre'])

    <div class="abs" style="left: 10mm; top: 54.4mm;">
        <table class="fl-liste">
            <tr><td class="lib">Matricule</td><td class="val" style="text-align: right;">{{ $carte['matricule'] }}</td></tr>
            <tr><td class="lib">Classe</td><td class="val" style="text-align: right;">{{ \Illuminate\Support\Str::limit($carte['classe'] ?? '—', 14) }}</td></tr>
            <tr><td class="lib">Né(e) le</td><td class="val" style="text-align: right;">{{ $carte['naissance'] ?? '—' }}</td></tr>
        </table>
    </div>

    <div class="abs centre" style="left: 8mm; top: 68.2mm; width: 38mm;"><span class="lib">Valable</span> <span class="val" style="color: {{ $c1 }};">{{ $annee->nom }}</span></div>
@else
    @if ($logo)<div class="abs centre" style="left: 22mm; top: 10.6mm; width: 10mm; height: 10mm;"><img src="{{ $logo }}" alt="" style="width: 10mm; height: 10mm;"></div>@endif
    @include('cartes.modeles._ecole', ['x' => 5, 'y' => $logo ? 22.4 : 15, 'l' => 44, 'classe' => 'centre', 'style' => "color: $c1;"])
    @include('cartes.modeles._coordonnees', ['x' => 5, 'y' => $logo ? 27.6 : 20.2, 'l' => 44, 'classe' => 'centre'])
    <div class="abs centre texte" style="left: 5mm; top: 38.6mm; width: 44mm; font-style: italic;">Carte personnelle. En cas de perte, merci de la rapporter à l'école.</div>

    <div class="abs" style="left: 6mm; top: 47mm; width: 20mm; height: 20mm;"><img src="{{ $carte['qr'] }}" alt="" style="width: 20mm; height: 20mm;"></div>
    <div class="abs centre mention" style="left: 3mm; top: 67.4mm; width: 26mm;">Scannez pour vérifier</div>
    @include('cartes.modeles._signature', ['x' => 29, 'y' => 48, 'l' => 20, 'h' => 11])

    <div class="abs" style="left: 5mm; top: 73.6mm; width: 30mm;"><div class="lib">Matricule</div><div class="val">{{ $carte['matricule'] }}</div>@include('cartes.modeles._numero')</div>
@endif
