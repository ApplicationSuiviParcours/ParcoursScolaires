@php
    $ecole = \App\Models\Etablissement::duDocument($eleve);
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Relevé de notes - {{ $eleve->nom }} {{ $eleve->prenom }}</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #111; }
        h1 { font-size: 16px; text-align: center; margin: 10px 0 4px; }
        .periode { text-align: center; margin-bottom: 14px; }
        .notes { width: 100%; border-collapse: collapse; }
        .notes th, .notes td { border: 1px solid #999; padding: 5px 7px; text-align: left; }
        .notes th { background: #e5e7eb; }
        .notes .nombre { text-align: center; }
        .signature { width: 45%; margin: 24px 0 0 55%; text-align: center; }
    </style>
</head>
<body>
    @include('documents.entete')

    <h1>Relevé de notes</h1>
    <div class="periode">{{ $stats['periode'] ?? 'Toutes périodes' }}</div>

    <p>
        <strong>Élève :</strong> {{ $eleve->nom }} {{ $eleve->prenom }}<br>
        <strong>Matricule :</strong> {{ $eleve->matricule }}
    </p>

    @if($notes->isNotEmpty())
        <table class="notes">
            <thead>
                <tr><th>Matière</th><th>Évaluation</th><th class="nombre">Note</th><th class="nombre">Coeff.</th><th>Observation</th></tr>
            </thead>
            <tbody>
                @foreach($notes as $note)
                    <tr>
                        <td>{{ $note->evaluation->matiere->nom ?? 'N/A' }}</td>
                        <td>{{ $note->evaluation->nom ?? 'N/A' }}</td>
                        <td class="nombre">{{ $ecole->noteAvecMax($note->note_sur_20) }}</td>
                        <td class="nombre">{{ $note->evaluation->coefficient ?? 1 }}</td>
                        <td>{{ $note->observation ?? '-' }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="2"><strong>Moyenne générale</strong></td>
                    <td class="nombre"><strong>{{ $ecole->noteAvecMax($stats['moyenne'] ?? 0) }}</strong></td>
                    <td colspan="2">{{ $stats['total_notes'] ?? 0 }} note(s)</td>
                </tr>
            </tbody>
        </table>
    @else
        <p>Aucune note disponible pour cette période.</p>
    @endif

    <div class="signature">
        @if($ecole->ville)Fait à {{ $ecole->ville }}, le @else Le @endif {{ now()->format('d/m/Y') }}<br>
        <strong>{{ $ecole->responsable_libelle }}</strong>
        @include('documents.signature')
    </div>
</body>
</html>
