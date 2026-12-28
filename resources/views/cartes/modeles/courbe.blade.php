{{-- Modèle « Courbe » (vertical, 54 × 85,6 mm) : haut coloré découpé par une grande courbe, liste d'informations. --}}
@php $S = \Illuminate\Support\Str::class; @endphp
@if ($face === 'style')
    .cb-ecole { font-size: 6pt; font-weight: bold; line-height: 1.2; }
    .cb-titre { font-size: 4.4pt; letter-spacing: 0.5mm; }
    .cb-nom { font-size: 8.6pt; font-weight: bold; color: {{ $fonce }}; }
    .cb-prenom { font-size: 7pt; color: #374151; }
    .cb-liste { border-collapse: collapse; width: 36mm; }
    .cb-liste td { padding: 0.55mm 0; vertical-align: bottom; }
    .cb-texte { font-size: 5pt; line-height: 1.4; color: #374151; }
@elseif ($face === 'recto')
    @if ($logo)@include('cartes.modeles._logo', ['x' => 4, 'y' => 3.5, 'd' => 8])@endif
    <div class="abs blanc cb-ecole" style="left: {{ $logo ? 13.5 : 4 }}mm; top: 3.8mm; width: {{ $logo ? 37 : 46 }}mm;">{{ $S::limit($ecole->nom, 55) }}</div>
    <div class="abs blanc cb-titre" style="left: {{ $logo ? 13.5 : 4 }}mm; top: 10.6mm;">CARTE SCOLAIRE</div>
    @include('cartes.modeles._photo', ['x' => 14, 'y' => 17, 'd' => 26])

    <div class="abs centre cb-nom" style="left: 3mm; top: 45.4mm; width: 48mm;">{{ $S::limit($carte['nom'], 24) }}</div>
    <div class="abs centre cb-prenom" style="left: 3mm; top: 49.4mm; width: 48mm;">{{ $S::limit($carte['prenom'], 30) }}</div>

    <div class="abs" style="left: 9mm; top: 54.6mm;">
        <table class="cb-liste">
            <tr><td class="lib">Matricule</td><td class="val" style="text-align: right;">{{ $carte['matricule'] }}</td></tr>
            <tr><td class="lib">Classe</td><td class="val" style="text-align: right;">{{ $S::limit($carte['classe'] ?? '—', 14) }}</td></tr>
            <tr><td class="lib">Né(e) le</td><td class="val" style="text-align: right;">{{ $carte['naissance'] ?? '—' }}</td></tr>
        </table>
    </div>

    <div class="abs centre" style="left: 4mm; top: 71.6mm; width: 46mm;"><span class="lib">Valable</span> <span class="val" style="color: {{ $c1 }};">{{ $annee->nom }}</span></div>
@else
    <div class="abs" style="left: 5mm; top: 5mm; width: 26mm;">
        <div class="val" style="color: {{ $fonce }}; font-size: 6pt;">CARTE SCOLAIRE</div>
        <div class="cb-texte" style="margin-top: 0.4mm;">{{ $annee->nom }}</div>
    </div>
    <div class="abs cb-texte" style="left: 5mm; top: 13.5mm; width: 44mm;">
        <div>• Carte personnelle et non transférable.</div>
        <div>• En cas de perte, merci de la rapporter à l'école.</div>
    </div>

    <div class="abs" style="left: 5mm; top: 25mm; width: 19mm; height: 19mm;"><img src="{{ $carte['qr'] }}" alt="" style="width: 19mm; height: 19mm;"></div>
    <div class="abs centre lib" style="left: 3mm; top: 44.6mm; width: 23mm; text-transform: none; letter-spacing: 0;">Scannez pour vérifier</div>
    @include('cartes.modeles._signature', ['x' => 27, 'y' => 25.5, 'l' => 22, 'h' => 15])
    <div class="abs cb-texte" style="left: 27mm; top: 41.6mm; width: 22mm; text-align: center;">{{ $carte['matricule'] }}</div>

    <div class="abs centre blanc cb-ecole" style="left: 4mm; top: 66mm; width: 46mm;">{{ $S::limit($ecole->nom, 60) }}</div>
    <div class="abs centre blanc" style="left: 4mm; top: 72.4mm; width: 46mm; font-size: 5pt; line-height: 1.35;">
        @if ($ecole->adresse){{ $S::limit($ecole->adresse, 50) }}<br>@endif
        @if ($lieu){{ $S::limit($lieu, 50) }}<br>@endif
        @if ($ecole->telephone)Tél. {{ $ecole->telephone }}@endif
    </div>
@endif
