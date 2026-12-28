{{-- Ticket de caisse (rouleau de 80 ou 58 mm) : noir et blanc, une seule colonne. --}}
@php
    $etroit = $largeurMm < 70;
    $logo = $ecole->image('logo');
    $qr = app(\App\Services\CarteScolaireService::class)->qr(\App\Support\VerificationRecu::adresse($paiement));
    $lignes = [
        'Date' => $paiement->date_paiement->format('d/m/Y'),
        'Élève' => $paiement->eleve->nom_complet,
        'Matricule' => $paiement->eleve->matricule,
        'Classe' => trim(($classe?->nom ?? '-') . ', ' . $paiement->anneeScolaire->nom),
        'Mode' => $paiement->mode_libelle . ($paiement->reference ? " ($paiement->reference)" : ''),
        'Versé par' => $paiement->payeur ?: null,
    ];
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Reçu {{ $paiement->numero }}</title>
    <style>
        @page { margin: 3mm {{ $etroit ? '2mm' : '3mm' }}; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: {{ $etroit ? '7px' : '8.5px' }}; color: #000; margin: 0; line-height: 1.35; }
        .c { text-align: center; }
        .trait { border-top: 1px dashed #000; margin: 5px 0; height: 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 1px 0; vertical-align: top; }
        .n { text-align: right; white-space: nowrap; padding-left: 4px; }
        .lib { color: #000; width: 34%; }
        .total td { font-size: {{ $etroit ? '9px' : '11px' }}; font-weight: bold; padding-top: 3px; }
        .annule { border: 2px solid #000; text-align: center; font-weight: bold; font-size: {{ $etroit ? '11px' : '14px' }}; padding: 3px; margin: 5px 0; }
    </style>
</head>
<body>
    <div class="c">
        @if($logo)<img src="{{ $logo }}" alt="Logo" style="max-height:{{ $etroit ? '11mm' : '14mm' }}; max-width:30mm; margin-bottom:3px;"><br>@endif
        <strong style="font-size:{{ $etroit ? '9px' : '11px' }};">{{ $ecole->nom }}</strong><br>
        @if($ecole->devise)<em>{{ $ecole->devise }}</em><br>@endif
        @include('documents.coordonnees', ['separateur' => '<br>'])
    </div>

    <div class="trait"></div>
    <div class="c"><strong style="font-size:{{ $etroit ? '9px' : '10.5px' }};">REÇU DE PAIEMENT</strong><br>{{ $paiement->numero }}</div>
    <div class="trait"></div>

    <table>
        @foreach(array_filter($lignes) as $libelle => $valeur)
            <tr><td class="lib">{{ $libelle }}</td><td>{{ $valeur }}</td></tr>
        @endforeach
    </table>

    <div class="trait"></div>
    <table>
        @foreach($paiement->detail ?? [] as $ligne)
            <tr><td>{{ $ligne['libelle'] }}</td><td class="n">{{ $ecole->montant($ligne['montant']) }}</td></tr>
        @endforeach
        <tr class="total"><td>TOTAL VERSÉ</td><td class="n">{{ $ecole->montant($paiement->montant) }}</td></tr>
        <tr><td>Reste à payer</td><td class="n">{{ $ecole->montant($paiement->reste_apres) }}</td></tr>
    </table>
    <p style="margin:4px 0 0;">Arrêté à la somme de : <strong>{{ \App\Support\NombreEnLettres::convertir($paiement->montant) }} {{ $ecole->monnaie === 'FCFA' ? 'francs CFA' : $ecole->monnaie }}</strong>.</p>

    @if($paiement->estAnnule())
        <div class="annule">ANNULÉ</div>
        <p style="margin:0;">Le {{ $paiement->annule_le->format('d/m/Y') }} : {{ $paiement->motif_annulation }}</p>
    @endif

    <div class="trait"></div>
    <p style="margin:0;">Reçu par : {{ $paiement->caissier }}</p>
    @if($ecole->responsable_libelle)<p style="margin:0;">{{ $ecole->responsable_libelle }}@if($ecole->responsable_nom) : {{ $ecole->responsable_nom }}@endif</p>@endif

    <div class="c" style="margin-top:6px;">
        <img src="{{ $qr }}" alt="QR code de vérification" style="width:{{ $etroit ? '20mm' : '24mm' }}; height:{{ $etroit ? '20mm' : '24mm' }};"><br>
        Scannez pour vérifier ce reçu.<br>
        Imprimé le {{ now()->format('d/m/Y à H:i') }}
    </div>
</body>
</html>
