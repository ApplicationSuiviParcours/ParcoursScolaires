{{--
    Planches de cartes scolaires (format carte bancaire 85,6 × 54 mm), 10 par feuille A4.
    Chaque planche de rectos est suivie de la planche des versos, colonnes inversées :
    imprimer en recto-verso avec retournement sur le bord long.
--}}
@php
    $L = 85.6; $H = 54;
    $gauche = (210 - 2 * $L) / 2;
    $haut = (297 - 5 * $H) / 2;
    $position = fn (int $i, bool $verso) => [
        'x' => $gauche + ($verso ? 1 - $i % 2 : $i % 2) * $L,
        'y' => $haut + intdiv($i, 2) * $H,
    ];
    $lieu = collect([$ecole->boite_postale ? 'BP ' . $ecole->boite_postale : null, $ecole->ville, $ecole->pays])->filter()->implode(', ');
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Cartes scolaires</title>
<style>
    @page { margin: 0; }
    body { margin: 0; font-family: 'DejaVu Sans', sans-serif; color: #111827; }
    .page { position: relative; width: 210mm; height: 297mm; page-break-after: always; overflow: hidden; }
    .page:last-child { page-break-after: auto; }
    .carte { position: absolute; width: {{ $L }}mm; height: {{ $H }}mm; overflow: hidden; outline: 0.2mm dashed #d1d5db; background: #ffffff; }
    .abs { position: absolute; }
    .bande { left: 0; top: 0; width: {{ $L }}mm; height: 12.5mm; background: {{ $couleur }}; }
    .logo { left: 3mm; top: 1.75mm; width: 9mm; height: 9mm; background: #ffffff; border-radius: 4.5mm; text-align: center; }
    .logo img { width: 7.6mm; height: 7.6mm; margin-top: 0.7mm; }
    .ecole { left: 14mm; top: 2mm; width: 69mm; color: #ffffff; font-size: 6.8pt; font-weight: bold; line-height: 1.2; }
    .titre { left: 14mm; top: 8.6mm; color: #ffffff; font-size: 5pt; letter-spacing: 0.6mm; }
    .photo { left: 4mm; top: 15.5mm; width: 21mm; height: 26mm; background: #f3f4f6; }
    .photo img { width: 21mm; height: 26mm; }
    .initiales { width: 21mm; padding-top: 9mm; text-align: center; font-size: 14pt; font-weight: bold; color: #9ca3af; }
    .infos { left: 29mm; top: 15mm; width: 53mm; }
    .nom { font-size: 9pt; font-weight: bold; line-height: 1.15; }
    .prenom { font-size: 8pt; margin-top: 0.4mm; }
    .libelle { font-size: 5pt; color: #6b7280; text-transform: uppercase; letter-spacing: 0.2mm; margin-top: 2mm; }
    .valeur { font-size: 7.5pt; font-weight: bold; }
    .colonne { position: absolute; top: 0; }
    .validite { left: 0; top: 45.5mm; width: {{ $L }}mm; background: #f3f4f6; font-size: 6.4pt; font-weight: bold; color: {{ $couleur }}; text-align: center; line-height: 1; padding-top: 2.9mm; height: 5.6mm; }
    .filet { left: 0; top: 0; width: {{ $L }}mm; height: 2.5mm; background: {{ $couleur }}; }
    .qr { left: 4mm; top: 7mm; width: 26mm; height: 26mm; }
    .qr img { width: 26mm; height: 26mm; }
    .scanner { left: 4mm; top: 34mm; width: 26mm; text-align: center; font-size: 4.8pt; color: #6b7280; }
    .coordonnees { left: 34mm; top: 6.5mm; width: 48mm; font-size: 6pt; line-height: 1.4; color: #374151; }
    .coordonnees strong { display: block; font-size: 7pt; color: #111827; margin-bottom: 0.6mm; }
    .perte { left: 34mm; top: 25mm; width: 48mm; font-size: 5.6pt; line-height: 1.35; color: #374151; font-style: italic; }
    .signature { left: 47mm; top: 36mm; width: 35mm; height: 15mm; background: #f9fafb; text-align: center; }
    .signature span { display: block; font-size: 4.8pt; color: #6b7280; padding-top: 0.8mm; }
    .signature img { height: 10mm; max-width: 16mm; margin: 0.3mm 0.5mm 0; }
    .annee-verso { left: 4mm; top: 41mm; width: 40mm; font-size: 5.6pt; color: #374151; }
</style>
</head>
<body>
@foreach ($pages as $page)
    {{-- Rectos --}}
    <div class="page">
        @foreach ($page as $i => $carte)
            @php $p = $position($i, false); @endphp
            <div class="carte" style="left: {{ $p['x'] }}mm; top: {{ $p['y'] }}mm;">
                <div class="abs bande"></div>
                @if ($logo)<div class="abs logo"><img src="{{ $logo }}" alt=""></div>@endif
                <div class="abs ecole" @if(!$logo) style="left: 4mm; width: 79mm;" @endif>{{ \Illuminate\Support\Str::limit($ecole->nom, 70) }}</div>
                <div class="abs titre" @if(!$logo) style="left: 4mm;" @endif>CARTE SCOLAIRE</div>

                <div class="abs photo">
                    @if ($carte['photo'])<img src="{{ $carte['photo'] }}" alt="">@else<div class="initiales">{{ $carte['initiales'] }}</div>@endif
                </div>

                <div class="abs infos">
                    <div class="nom">{{ \Illuminate\Support\Str::limit($carte['nom'], 28) }}</div>
                    <div class="prenom">{{ \Illuminate\Support\Str::limit($carte['prenom'], 32) }}</div>
                    <div class="libelle">Matricule</div>
                    <div class="valeur">{{ $carte['matricule'] }}</div>
                    <div style="position: relative; height: 8mm;">
                        <div class="colonne" style="left: 0; width: 26mm;"><div class="libelle">Classe</div><div class="valeur">{{ $carte['classe'] ?? '—' }}</div></div>
                        <div class="colonne" style="left: 27mm; width: 26mm;"><div class="libelle">Né(e) le</div><div class="valeur">{{ $carte['naissance'] ?? '—' }}</div></div>
                    </div>
                </div>

                <div class="abs validite">Valable pour l'année scolaire {{ $annee->nom }}</div>
            </div>
        @endforeach
    </div>

    {{-- Versos, à la même place une fois la feuille retournée --}}
    <div class="page">
        @foreach ($page as $i => $carte)
            @php $p = $position($i, true); @endphp
            <div class="carte" style="left: {{ $p['x'] }}mm; top: {{ $p['y'] }}mm;">
                <div class="abs filet"></div>
                <div class="abs qr"><img src="{{ $carte['qr'] }}" alt=""></div>
                <div class="abs scanner">Scannez pour vérifier la carte</div>

                <div class="abs coordonnees">
                    <strong>{{ \Illuminate\Support\Str::limit($ecole->nom, 60) }}</strong>
                    @if ($ecole->adresse){{ \Illuminate\Support\Str::limit($ecole->adresse, 60) }}<br>@endif
                    @if ($lieu){{ $lieu }}<br>@endif
                    @if ($ecole->telephone)Tél. {{ $ecole->telephone }}@endif
                </div>

                <div class="abs perte">Carte personnelle. En cas de perte, merci de la rapporter à l'école.</div>

                <div class="abs annee-verso">{{ $carte['matricule'] }} · {{ $annee->nom }}</div>

                <div class="abs signature">
                    <span>{{ $ecole->responsable_titre ?: 'Signature et cachet' }}</span>
                    @if ($signature)<img src="{{ $signature }}" alt="">@endif
                    @if ($cachet)<img src="{{ $cachet }}" alt="">@endif
                </div>
            </div>
        @endforeach
    </div>
@endforeach
</body>
</html>
