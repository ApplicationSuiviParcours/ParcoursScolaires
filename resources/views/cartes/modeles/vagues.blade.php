{{-- Modèle « Vagues » (vertical, 54 × 85,6 mm) : bandeau sombre ondulé, photo ronde sur la vague. --}}
@if ($face === 'style')
    .vg-titre { font-size: 4.8pt; letter-spacing: 0.6mm; }
@elseif ($face === 'recto')
    @if ($logo)@include('cartes.modeles._logo', ['x' => 23, 'y' => 3, 'd' => 8])@endif
    @include('cartes.modeles._ecole', ['x' => 4, 'y' => $logo ? 12.4 : 8, 'l' => 46, 'classe' => 'centre blanc'])
    <div class="abs centre blanc vg-titre" style="left: 4mm; top: {{ $logo ? 18.6 : 14.4 }}mm; width: 46mm;">CARTE SCOLAIRE</div>
    @include('cartes.modeles._photo', ['x' => 13.8, 'y' => 24.8, 'd' => 26.4])

    @include('cartes.modeles._nom', ['x' => 3, 'y' => 53.4, 'l' => 48, 'classe' => 'centre'])

    <div class="abs centre" style="left: 3mm; top: 62.6mm; width: 23mm;"><div class="lib">Matricule</div><div class="val">{{ $carte['matricule'] }}</div></div>
    <div class="abs centre" style="left: 28mm; top: 62.6mm; width: 23mm;"><div class="lib">Classe</div><div class="val">{{ \Illuminate\Support\Str::limit($carte['classe'] ?? '—', 14) }}</div></div>
    <div class="abs centre" style="left: 3mm; top: 69.4mm; width: 48mm;"><span class="lib">Né(e) le</span> <span class="val">{{ $carte['naissance'] ?? '—' }}</span></div>

    <div class="abs centre" style="left: 13mm; top: 76.4mm; width: 28mm;"><div class="lib">Valable</div><div class="val" style="color: {{ $c1 }};">{{ $annee->nom }}</div></div>
@else
    <div class="abs" style="left: 4mm; top: 8mm; width: 22mm; height: 22mm;"><img src="{{ $carte['qr'] }}" alt="" style="width: 22mm; height: 22mm;"></div>
    <div class="abs centre mention" style="left: 2mm; top: 30.8mm; width: 26mm;">Scannez pour vérifier</div>

    <div class="abs" style="left: 28.5mm; top: 8.4mm; width: 22mm;">
        <div class="val" style="color: {{ $fonce }}; font-size: 5.6pt;">Carte personnelle</div>
        <div class="texte" style="font-style: italic; margin-top: 0.6mm;">En cas de perte, merci de la rapporter à l'école.</div>
        <div class="lib" style="margin-top: 1.6mm;">Matricule</div>
        <div class="val">{{ $carte['matricule'] }}</div>
        @include('cartes.modeles._numero')
    </div>
    @include('cartes.modeles._signature', ['x' => 28.5, 'y' => 31.4, 'l' => 22, 'h' => 9])

    @if ($logo)@include('cartes.modeles._logo', ['x' => 23.5, 'y' => 57.4, 'd' => 7])@endif
    @include('cartes.modeles._ecole', ['x' => 4, 'y' => $logo ? 66 : 61, 'l' => 46, 'classe' => 'centre blanc'])
    @include('cartes.modeles._coordonnees', ['x' => 4, 'y' => $logo ? 72 : 67, 'l' => 46, 'classe' => 'centre', 'style' => 'color: #ffffff;'])
@endif
