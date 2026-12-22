{{-- Livret de parcours scolaire (PDF A4). Reçoit : $eleve, $ecole, $seuil, $etapes, $stats. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Livret de parcours - {{ $eleve->nom_complet }}</title>
    <style>
        @page { margin: 28px 34px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #111827; }
        h1 { font-size: 17px; text-align: center; letter-spacing: 1px; margin: 10px 0 2px; color: #1e3a5f; }
        .sous-titre { text-align: center; color: #4b5563; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        .identite td { padding: 3px 4px; border: none; }
        .identite .libelle { color: #4b5563; width: 22%; }
        .annees th { background: #1e3a5f; color: #fff; font-size: 9.5px; padding: 5px 4px; text-align: left; }
        .annees td { border-bottom: 1px solid #d1d5db; padding: 5px 4px; vertical-align: top; }
        .annees tr.ailleurs td { background: #f3f4f6; }
        .petit { font-size: 8.5px; color: #6b7280; }
        .bilan { margin-top: 12px; border: 1px solid #d1d5db; padding: 8px; }
        .bilan td { padding: 2px 4px; }
        .pied { margin-top: 18px; }
        .note-bas { margin-top: 14px; font-size: 8.5px; color: #6b7280; }
    </style>
</head>
<body>
    @include('documents.entete-officiel')

    <h1>LIVRET DE PARCOURS SCOLAIRE</h1>
    <div class="sous-titre">Établi le {{ now()->format('d/m/Y') }}</div>

    <table class="identite">
        <tr>
            <td class="libelle">Nom et prénoms</td><td><strong>{{ $eleve->nom_complet }}</strong></td>
            <td class="libelle">Matricule</td><td><strong>{{ $eleve->matricule }}</strong></td>
        </tr>
        <tr>
            <td class="libelle">Né(e) le</td>
            <td>{{ $eleve->date_naissance?->format('d/m/Y') ?? '--' }}@if($eleve->lieu_naissance) à {{ $eleve->lieu_naissance }}@endif</td>
            <td class="libelle">Sexe</td><td>{{ match ($eleve->genre) { 'm' => 'Masculin', 'f' => 'Féminin', default => '--' } }}</td>
        </tr>
    </table>

    <table class="annees" style="margin-top:10px;">
        <thead>
            <tr>
                <th style="width:12%;">Année</th>
                <th style="width:27%;">Établissement</th>
                <th style="width:13%;">Classe</th>
                <th style="width:11%;">Cycle</th>
                <th style="width:12%;">Moyenne</th>
                <th style="width:8%;">Rang</th>
                <th style="width:17%;">Décision</th>
            </tr>
        </thead>
        <tbody>
            @forelse($etapes->reverse() as $e)
                <tr class="{{ $e['interne'] ? '' : 'ailleurs' }}">
                    <td>{{ $e['annee'] }}</td>
                    <td>{{ $e['ecole'] }}@if(!$e['interne'] && $e['ville'])<br><span class="petit">{{ $e['ville'] }}</span>@endif</td>
                    <td>{{ $e['classe'] }}@if($e['redoublant'])<br><span class="petit">redoublant</span>@endif</td>
                    <td>{{ $e['cycle'] ?? '--' }}</td>
                    <td>{{ $e['moyenne'] !== null ? $ecole->noteAvecMax($e['moyenne']) : '--' }}</td>
                    <td>{{ $e['meilleur_rang'] ?? '--' }}</td>
                    <td>{{ $e['decision_libelle'] }}@if($e['motif'])<br><span class="petit">{{ $e['motif'] }}</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center; padding:14px;">Aucune année enregistrée.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="bilan">
        <tr>
            <td><strong>Années de scolarité :</strong> {{ $stats['nombre_annees'] }}@if($stats['annees_ailleurs']) (dont {{ $stats['annees_ailleurs'] }} dans un autre établissement)@endif</td>
            <td><strong>Moyenne générale :</strong> {{ $stats['moyenne_globale'] !== null ? $ecole->noteAvecMax($stats['moyenne_globale']) : '--' }}</td>
        </tr>
        <tr>
            <td><strong>Redoublements :</strong> {{ $stats['redoublements'] }}</td>
            <td><strong>Moyenne de passage :</strong> {{ $ecole->noteAvecMax($seuil) }}</td>
        </tr>
    </table>

    <table class="pied">
        <tr>
            <td style="width:55%; border:none;"></td>
            <td style="width:45%; border:none; text-align:center;">
                @if($ecole->ville)Fait à {{ $ecole->ville }}, le @else Le @endif {{ now()->format('d/m/Y') }}<br>
                <strong>{{ $ecole->responsable_libelle }}</strong>
                @include('documents.signature', ['hauteur' => 60])
            </td>
        </tr>
    </table>

    <p class="note-bas">
        Rang : meilleur rang obtenu dans l'année. Moyenne : moyenne des bulletins de l'année.
        Lignes grises : années déclarées dans un autre établissement, non vérifiées par {{ $ecole->nom }}.
        « Moyenne suffisante » ou « insuffisante » : décision de fin d'année non encore enregistrée.
    </p>
</body>
</html>
