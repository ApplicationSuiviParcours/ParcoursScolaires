<?php

namespace App\Support;

use App\Models\Etablissement;
use App\Models\Paiement;
use Barryvdh\DomPDF\Facade\Pdf;

class RecuPdf
{
    public static function creer(Paiement $paiement): \Barryvdh\DomPDF\PDF
    {
        return Pdf::loadView('finances.exports.recu', [
            'paiement' => $paiement->loadMissing(['eleve', 'anneeScolaire']),
            'classe' => $paiement->eleve->inscriptions()->where('annee_scolaire_id', $paiement->annee_scolaire_id)->with('classe')->latest('id')->first()?->classe,
            'ecole' => Etablissement::duDocument($paiement),
        ])->setPaper('a5', 'landscape');
    }
}
