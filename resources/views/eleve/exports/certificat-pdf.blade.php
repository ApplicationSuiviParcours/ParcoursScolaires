@php
    $ecole = \App\Models\Etablissement::duDocument($eleve);
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Certificat de Réussite - {{ $eleve->nom_complet }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 0;
        }
        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            background-color: #ffffff;
            font-family: 'Times New Roman', Georgia, serif;
            color: #0f172a;
        }
        /* Cadre extérieur double élégant */
        .certificate-border {
            position: absolute;
            top: 20px;
            left: 20px;
            right: 20px;
            bottom: 20px;
            border: 6px double #ca8a04; /* Couleur Or */
            padding: 3px;
            box-sizing: border-box;
        }
        .certificate-inner-border {
            border: 2px solid #1e293b; /* Gris-bleu très foncé */
            /* Calé sur les quatre côtés : DomPDF ajoute les marges à height:100% et sortirait du cadre. */
            position: absolute;
            top: 3px;
            left: 3px;
            right: 3px;
            bottom: 3px;
            padding: 22px 50px;
        }
        /* Ornements de coin */
        .corner-ornament-tl {
            position: absolute;
            top: 10px;
            left: 10px;
            width: 25px;
            height: 25px;
            border-top: 3px solid #ca8a04;
            border-left: 3px solid #ca8a04;
        }
        .corner-ornament-tr {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 25px;
            height: 25px;
            border-top: 3px solid #ca8a04;
            border-right: 3px solid #ca8a04;
        }
        .corner-ornament-bl {
            position: absolute;
            bottom: 10px;
            left: 10px;
            width: 25px;
            height: 25px;
            border-bottom: 3px solid #ca8a04;
            border-left: 3px solid #ca8a04;
        }
        .corner-ornament-br {
            position: absolute;
            bottom: 10px;
            right: 10px;
            width: 25px;
            height: 25px;
            border-bottom: 3px solid #ca8a04;
            border-right: 3px solid #ca8a04;
        }
        /* En-tête */
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .republique {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-weight: bold;
            color: #475569;
            margin: 0;
        }
        .ministere {
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #64748b;
            margin-top: 2px;
            margin-bottom: 10px;
        }
        .school-name {
            font-size: 24px;
            font-weight: bold;
            color: #1e293b;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin: 3px 0;
        }
        .school-tagline {
            font-size: 9px;
            font-style: italic;
            color: #ca8a04;
            margin: 0;
            letter-spacing: 1px;
        }
        /* Corps du Certificat */
        .title-container {
            text-align: center;
            margin-bottom: 20px;
        }
        .title {
            font-size: 34px;
            font-weight: bold;
            color: #ca8a04;
            text-transform: uppercase;
            letter-spacing: 3px;
            margin: 0;
        }
        .subtitle {
            font-size: 12px;
            font-style: italic;
            color: #475569;
            margin-top: 3px;
            letter-spacing: 1px;
        }
        .certify-text {
            text-align: center;
            font-size: 15px;
            line-height: 1.7;
            margin: 0 auto;
            max-width: 720px;
            color: #334155;
        }
        .student-name {
            font-size: 22px;
            font-weight: bold;
            color: #1e293b;
            border-bottom: 1px dashed #cbd5e1;
            padding-bottom: 2px;
            margin: 5px 0;
            display: inline-block;
            letter-spacing: 0.5px;
        }
        .highlight {
            font-weight: bold;
            color: #1e293b;
        }
        .decision-badge {
            font-size: 18px;
            font-weight: bold;
            color: #16a34a; /* Vert admis */
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin: 8px 0;
        }
        /* Bas de page / Signatures */
        .footer-table {
            width: 100%;
            margin-top: 14px;
            border-collapse: collapse;
        }
        .footer-cell {
            width: 33.33%;
            vertical-align: top;
            text-align: center;
        }
        .signature-title {
            font-size: 12px;
            font-weight: bold;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 40px;
        }
        .signature-name {
            font-size: 11px;
            font-weight: bold;
            color: #1e293b;
            line-height: 1.4;
        }
        .signature-line {
            width: 130px;
            border-bottom: 1px solid #cbd5e1;
            margin: 8px auto;
        }
        .metadata {
            position: absolute;
            bottom: 10px;
            left: 30px;
            font-size: 8px;
            color: #94a3b8;
        }
    </style>
</head>
<body>
    <div class="certificate-border">
        <div class="certificate-inner-border">
            <!-- Ornements de coins -->
            <div class="corner-ornament-tl"></div>
            <div class="corner-ornament-tr"></div>
            <div class="corner-ornament-bl"></div>
            <div class="corner-ornament-br"></div>

            <!-- En-tête de l'établissement -->
            <div class="header">
                @if($logo = $ecole->image('logo'))<img src="{{ $logo }}" alt="Logo" style="max-height:55px; max-width:120px;">@endif
                @if($ecole->pays)<div class="republique">{{ $ecole->pays }}</div>@endif
                @if($ecole->tutelle)<div class="ministere">{{ implode(' - ', array_filter(array_map('trim', explode("\n", $ecole->tutelle)))) }}</div>@endif
                <div class="school-name">{{ $ecole->nom }}</div>
                @if($ecole->devise)<div class="school-tagline">{{ $ecole->devise }}</div>@endif
            </div>

            <!-- Titre du Certificat -->
            <div class="title-container">
                <h1 class="title">Certificat de Réussite</h1>
                <div class="subtitle">Attestation Officielle de Fin de Cycle Annuel</div>
            </div>

            <!-- Corps du texte -->
            <div class="certify-text">
                La Direction de l'établissement « {{ $ecole->nom }} »<br>
                certifie solennellement par la présente que l'élève :<br>
                <div class="student-name">{{ $eleve->nom_complet }}</div><br>
                Né(e) le <span class="highlight">{{ $eleve->date_naissance->format('d/m/Y') }}</span> à <span class="highlight">{{ $eleve->lieu_naissance }}</span>, titulaire du matricule <span class="highlight">{{ $eleve->matricule }}</span>,<br>
                a suivi avec assiduité les enseignements prescrits pour la classe de :<br>
                <span class="highlight" style="font-size: 17px; color: #ca8a04;">{{ $inscription->classe->nom }}</span><br>
                au cours de l'année scolaire <span class="highlight">{{ $anneeScolaire->nom }}</span>.<br>
                Ayant obtenu une Moyenne Générale Annuelle de <span class="highlight" style="font-size: 16px;">{{ number_format($moyenneAnnee, 2) }}/20</span>,<br>
                l'élève est déclaré(e) officiellement :
                <div class="decision-badge">Admis(e) en classe supérieure</div>
                avec la mention <span class="highlight" style="font-style: italic;">{{ $mention }}</span>.
            </div>

            <!-- Signatures et Sceau -->
            <table class="footer-table">
                <tr>
                    <td class="footer-cell">
                        <div class="signature-title">Le Secrétaire Général</div>
                        <div class="signature-line"></div>
                    </td>
                    <td class="footer-cell" style="vertical-align: middle;">
                    </td>
                    <td class="footer-cell">
                        <div class="signature-name">@if($ecole->ville)Fait à {{ $ecole->ville }}, le @else Le @endif {{ date('d/m/Y') }}</div>
                        <div class="signature-title" style="margin:4px 0 0;">{{ $ecole->responsable_libelle }}</div>
                        @include('documents.signature', ['hauteur' => 50])
                    </td>
                </tr>
            </table>

            <!-- Identifiant de vérification unique -->
            <div class="metadata">
                Certificat de réussite {{ $ecole->nom }} généré le {{ date('d/m/Y H:i:s') }} | Code d'authenticité : {{ md5($eleve->matricule . $anneeScolaire->id) }}
            </div>
        </div>
    </div>
</body>
</html>
