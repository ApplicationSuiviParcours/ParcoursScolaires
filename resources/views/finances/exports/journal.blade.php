@php $ecole = \App\Models\Etablissement::duDocument(); @endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"><title>Journal de caisse</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #111; }
        h1 { font-size: 15px; margin: 4px 0 10px; }
        .l { width: 100%; border-collapse: collapse; } .l th, .l td { border: 1px solid #999; padding: 4px 6px; text-align: left; } .l th { background: #e5e7eb; } .l .n { text-align: right; white-space: nowrap; }
    </style>
</head>
<body>
    @include('documents.entete')
    <h1>Journal de caisse du {{ \Illuminate\Support\Carbon::parse($filtres['du'])->format('d/m/Y') }} au {{ \Illuminate\Support\Carbon::parse($filtres['au'])->format('d/m/Y') }}</h1>
    <table class="l">
        <thead><tr><th>Reçu</th><th>Date</th><th>Élève</th><th>Mode</th><th>Référence</th><th>Caissier</th><th class="n">Montant</th></tr></thead>
        <tbody>
            @foreach($paiements as $p)
                <tr><td>{{ $p->numero }}</td><td>{{ $p->date_paiement->format('d/m/Y') }}</td><td>{{ $p->eleve?->nom_complet }}</td><td>{{ $p->mode_libelle }}</td><td>{{ $p->reference }}</td><td>{{ $p->caissier }}</td><td class="n">{{ $p->estAnnule() ? 'Annulé ' : '' }}{{ $ecole->montant($p->montant) }}</td></tr>
            @endforeach
            <tr><td colspan="6"><strong>Total encaissé, hors annulations</strong></td><td class="n"><strong>{{ $ecole->montant($paiements->where('statut', 'valide')->sum('montant')) }}</strong></td></tr>
        </tbody>
    </table>
</body>
</html>
