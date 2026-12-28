{{-- Modèle « Vagues » (vertical, 54 × 85,6 mm) : bandeau sombre ondulé, photo ronde sur la vague. --}}
@php $S = \Illuminate\Support\Str::class; @endphp
@if ($face === 'style')
    .vg-ecole { font-size: 6.2pt; font-weight: bold; line-height: 1.2; }
    .vg-titre { font-size: 4.5pt; letter-spacing: 0.6mm; }
    .vg-nom { font-size: 8.6pt; font-weight: bold; color: {{ $fonce }}; }
    .vg-prenom { font-size: 7pt; color: #374151; }
    .vg-texte { font-size: 5pt; line-height: 1.35; color: #374151; }
@elseif ($face === 'recto')
    @if ($logo)@include('cartes.modeles._logo', ['x' => 23, 'y' => 3, 'd' => 8])@endif
    <div class="abs centre blanc vg-ecole" style="left: 4mm; top: {{ $logo ? 12 : 8 }}mm; width: 46mm;">{{ $S::limit($ecole->nom, 60) }}</div>
    <div class="abs centre blanc vg-titre" style="left: 4mm; top: {{ $logo ? 19.3 : 15.5 }}mm; width: 46mm;">CARTE SCOLAIRE</div>
    @include('cartes.modeles._photo', ['x' => 13.8, 'y' => 24.8, 'd' => 26.4])

    <div class="abs centre vg-nom" style="left: 3mm; top: 53.6mm; width: 48mm;">{{ $S::limit($carte['nom'], 24) }}</div>
    <div class="abs centre vg-prenom" style="left: 3mm; top: 57.6mm; width: 48mm;">{{ $S::limit($carte['prenom'], 30) }}</div>

    <div class="abs centre" style="left: 4mm; top: 62.6mm; width: 22mm;"><div class="lib">Matricule</div><div class="val">{{ $carte['matricule'] }}</div></div>
    <div class="abs centre" style="left: 28mm; top: 62.6mm; width: 22mm;"><div class="lib">Classe</div><div class="val">{{ $S::limit($carte['classe'] ?? '—', 14) }}</div></div>
    <div class="abs centre" style="left: 4mm; top: 69mm; width: 46mm;"><span class="lib">Né(e) le</span> <span class="val">{{ $carte['naissance'] ?? '—' }}</span></div>

    <div class="abs centre" style="left: 13mm; top: 76.6mm; width: 28mm;"><div class="lib">Valable</div><div class="val" style="color: {{ $c1 }};">{{ $annee->nom }}</div></div>
@else
    <div class="abs" style="left: 4mm; top: 8mm; width: 21mm; height: 21mm;"><img src="{{ $carte['qr'] }}" alt="" style="width: 21mm; height: 21mm;"></div>
    <div class="abs centre lib" style="left: 3mm; top: 30mm; width: 23mm; text-transform: none; letter-spacing: 0;">Scannez pour vérifier</div>

    <div class="abs vg-texte" style="left: 27.5mm; top: 8.5mm; width: 23mm;">
        <div class="val" style="color: {{ $fonce }}; font-size: 6pt;">Carte personnelle</div>
        <div style="font-style: italic; margin-top: 0.6mm;">En cas de perte, merci de la rapporter à l'école.</div>
        <div style="margin-top: 1mm;">{{ $carte['matricule'] }} · {{ $annee->nom }}</div>
    </div>
    @include('cartes.modeles._signature', ['x' => 27.5, 'y' => 29, 'l' => 22.5, 'h' => 15])

    @if ($logo)@include('cartes.modeles._logo', ['x' => 23.5, 'y' => 57.5, 'd' => 7])@endif
    <div class="abs centre blanc vg-ecole" style="left: 4mm; top: {{ $logo ? 66 : 61 }}mm; width: 46mm;">{{ $S::limit($ecole->nom, 60) }}</div>
    <div class="abs centre blanc" style="left: 4mm; top: {{ $logo ? 72.6 : 67.6 }}mm; width: 46mm; font-size: 5pt; line-height: 1.35;">
        @if ($ecole->adresse){{ $S::limit($ecole->adresse, 50) }}<br>@endif
        @if ($lieu){{ $S::limit($lieu, 50) }}<br>@endif
        @if ($ecole->telephone)Tél. {{ $ecole->telephone }}@endif
    </div>
@endif
