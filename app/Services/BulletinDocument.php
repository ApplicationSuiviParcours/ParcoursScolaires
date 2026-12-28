<?php

namespace App\Services;

use App\Models\Bulletin;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

/** Bulletin officiel : même document à l'écran (administration) et en PDF (application mobile). */
class BulletinDocument
{
    public function __construct(private CalculBulletinService $calcul)
    {
    }

    public function donnees(Bulletin $bulletin): array
    {
        $bulletin->loadMissing(['eleve', 'classe', 'anneeScolaire']);
        $resultat = $this->calcul->pourBulletin($bulletin);

        return [
            'bulletin' => $bulletin,
            'notesParMatiere' => $resultat['matieres'],
            'moyenneGenerale' => $bulletin->moyenne_generale ?? $resultat['moyenne'] ?? 0,
            'totalPoints' => $resultat['total_points'],
            'totalCoeffs' => $resultat['total_coefficients'],
            'absences' => $bulletin->anneeScolaire ? \App\Support\BilanAbsences::pour((int) $bulletin->eleve_id, $bulletin->anneeScolaire, (string) $bulletin->periode) : null,
        ];
    }

    /** Réponse PDF à afficher dans le lecteur du téléphone. */
    public function reponsePdf(Bulletin $bulletin)
    {
        $nom = 'bulletin_' . Str::slug($bulletin->eleve?->nom . ' ' . $bulletin->eleve?->prenom . ' ' . $bulletin->periode . ' ' . $bulletin->anneeScolaire?->nom, '_') . '.pdf';

        return response(Pdf::loadView('admin.bulletins.print', $this->donnees($bulletin))->setPaper('A4')->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $nom . '"',
        ]);
    }
}
