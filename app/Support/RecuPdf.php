<?php

namespace App\Support;

use App\Models\Etablissement;
use App\Models\Paiement;
use Barryvdh\DomPDF\Facade\Pdf;

class RecuPdf
{
    /** Largeur du rouleau des imprimantes de caisse, en millimètres. */
    public const TICKETS = ['ticket' => 80, 'ticket58' => 58];

    private const POINTS_PAR_MM = 72 / 25.4;

    /** @param string $format « a5 » (feuille), « ticket » (80 mm) ou « ticket58 » (58 mm) */
    public static function creer(Paiement $paiement, string $format = 'a5'): \Barryvdh\DomPDF\PDF
    {
        $donnees = [
            'paiement' => $paiement->loadMissing(['eleve', 'anneeScolaire']),
            'classe' => $paiement->eleve->inscriptions()->where('annee_scolaire_id', $paiement->annee_scolaire_id)->with('classe')->latest('id')->first()?->classe,
            'ecole' => Etablissement::duDocument($paiement),
        ];

        if (!isset(self::TICKETS[$format])) {
            return Pdf::loadView('finances.exports.recu', $donnees)->setPaper('a5', 'landscape');
        }

        // Un rouleau n'a pas de hauteur fixe : un premier rendu mesure le contenu, le second coupe juste après.
        $largeur = self::TICKETS[$format] * self::POINTS_PAR_MM;
        $donnees['largeurMm'] = self::TICKETS[$format];
        $bas = 0.0;
        $essai = Pdf::loadView('finances.exports.ticket', $donnees)->setPaper([0, 0, $largeur, 3000]);
        $essai->getDomPDF()->setCallbacks([['event' => 'end_frame', 'f' => function ($cadre) use (&$bas) {
            $boite = $cadre->get_border_box();
            $bas = max($bas, (float) $boite['y'] + (float) $boite['h']);
        }]]);
        $essai->render();
        $hauteur = min(3000, max(80 * self::POINTS_PAR_MM, $bas + 8 * self::POINTS_PAR_MM));

        return Pdf::loadView('finances.exports.ticket', $donnees)->setPaper([0, 0, $largeur, $hauteur]);
    }
}
