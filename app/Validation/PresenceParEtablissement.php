<?php

namespace App\Validation;

use App\Support\Cloisonnement;
use App\Support\EtablissementCourant;
use Illuminate\Validation\DatabasePresenceVerifier;

/**
 * Les règles « exists: » et « unique: » interrogent la base sans passer par les modèles :
 * le filtre par établissement est donc ajouté ici, pour toutes les règles à la fois.
 */
class PresenceParEtablissement extends DatabasePresenceVerifier
{
    /** Uniques dans l'école. E-mails et matricules restent uniques partout : ils servent à se connecter. */
    private const UNIQUES_PAR_ETABLISSEMENT = ['annee_scolaires', 'matieres'];

    private bool $existence = false;

    public function pendantExistence(callable $verification): mixed
    {
        $this->existence = true;

        try {
            return $verification();
        } finally {
            $this->existence = false;
        }
    }

    protected function table($table)
    {
        $query = parent::table($table);
        $filtre = app(EtablissementCourant::class)->filtre();

        if ($filtre !== null && Cloisonnement::concerne($table)
            && ($this->existence || in_array($table, self::UNIQUES_PAR_ETABLISSEMENT, true))) {
            Cloisonnement::appliquer($query, $table, $filtre);
        }

        return $query;
    }
}
