<?php

namespace App\Support;

/**
 * Nombre de lignes par page des listes du site : 5 par défaut, ou le choix « Afficher » de la personne,
 * gardé pendant sa visite. L'API de l'application mobile garde ses propres tailles.
 */
final class Pagination
{
    public const CHOIX = [5, 10, 25, 50];

    public const DEFAUT = 5;

    public static function parPage(): int
    {
        $requete = request();
        $demande = (int) $requete->query('par_page');
        $session = $requete->hasSession() ? $requete->session() : null;

        if (in_array($demande, self::CHOIX, true)) {
            $session?->put('par_page', $demande);

            return $demande;
        }

        $garde = (int) $session?->get('par_page');

        return in_array($garde, self::CHOIX, true) ? $garde : self::DEFAUT;
    }
}
