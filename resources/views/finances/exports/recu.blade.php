@php
    // Couleur de l'école : nuance foncée pour que le texte blanc reste lisible, nuance claire pour les en-têtes.
    $nuances = \App\Support\Palette::nuances($ecole->couleurPrincipale());
    $rgb = fn (int $n) => 'rgb(' . str_replace(' ', ',', $nuances[$n]) . ')';
    $qr = app(\App\Services\CarteScolaireService::class)->qr(\App\Support\VerificationRecu::adresse($paiement));
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Reçu {{ $paiement->numero }}</title>
    <style>
        @page { margin: 22px 28px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5px; color: #111; }
        .titre { width: 100%; border-collapse: collapse; background: {{ $rgb(700) }}; color: #fff; }
        .titre td { padding: 6px 10px; font-size: 12px; font-weight: bold; }
        .infos, .detail { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .infos td { padding: 2px 0; }
        .detail th, .detail td { border: 1px solid #999; padding: 4px 7px; text-align: left; }
        .detail th { background: {{ $rgb(100) }}; color: {{ $rgb(900) }}; }
        .detail .n { text-align: right; white-space: nowrap; }
        .annule { position: fixed; top: 130px; left: 90px; font-size: 64px; font-weight: bold; color: #b91c1c; opacity: .28; transform: rotate(-18deg); }
    </style>
</head>
<body>
    @if($paiement->estAnnule())<div class="annule">ANNULÉ</div>@endif
    @include('documents.entete')
    <table class="titre"><tr><td>REÇU DE PAIEMENT</td><td style="text-align:right;">{{ $paiement->numero }}</td></tr></table>
    <table class="infos">
        <tr><td style="width:55%;"><strong>Élève :</strong> {{ $paiement->eleve->nom_complet }}</td><td><strong>Date :</strong> {{ $paiement->date_paiement->format('d/m/Y') }}</td></tr>
        <tr><td><strong>Matricule :</strong> {{ $paiement->eleve->matricule }}</td><td><strong>Mode :</strong> {{ $paiement->mode_libelle }}{{ $paiement->reference ? " ($paiement->reference)" : '' }}</td></tr>
        <tr><td><strong>Classe :</strong> {{ $classe?->nom ?? '-' }}, {{ $paiement->anneeScolaire->nom }}</td><td><strong>Versé par :</strong> {{ $paiement->payeur ?: '-' }}</td></tr>
    </table>
    <table class="detail">
        <thead><tr><th>Frais réglés</th><th class="n">Montant</th></tr></thead>
        <tbody>
            @foreach($paiement->detail ?? [] as $ligne)<tr><td>{{ $ligne['libelle'] }}</td><td class="n">{{ $ecole->montant($ligne['montant']) }}</td></tr>@endforeach
            <tr><td><strong>Total versé</strong></td><td class="n"><strong>{{ $ecole->montant($paiement->montant) }}</strong></td></tr>
            <tr><td>Reste à payer après ce versement</td><td class="n">{{ $ecole->montant($paiement->reste_apres) }}</td></tr>
        </tbody>
    </table>
    <p style="margin:8px 0;">Arrêté à la somme de : <strong>{{ \App\Support\NombreEnLettres::convertir($paiement->montant) }} {{ $ecole->monnaie === 'FCFA' ? 'francs CFA' : $ecole->monnaie }}</strong>.</p>
    @if($paiement->estAnnule())<p style="color:#b91c1c;"><strong>Annulé le {{ $paiement->annule_le->format('d/m/Y') }} :</strong> {{ $paiement->motif_annulation }}</p>@endif
    <table style="width:100%;"><tr>
        <td style="width:50%; vertical-align:top;">
            Reçu par : {{ $paiement->caissier }}
            <table style="border-collapse:collapse; margin-top:6px;"><tr>
                <td style="padding:0; vertical-align:middle;"><img src="{{ $qr }}" alt="QR code de vérification" style="width:58px; height:58px;"></td>
                <td style="padding:0 0 0 7px; vertical-align:middle; font-size:8px; color:#444; line-height:1.4;">Scannez ce code pour vérifier<br>que ce reçu est authentique<br>et qu'il n'a pas été annulé.</td>
            </tr></table>
        </td>
        <td style="width:50%; text-align:center;"><strong>{{ $ecole->responsable_libelle }}</strong>@include('documents.signature', ['hauteur' => 45])</td>
    </tr></table>
</body>
</html>
