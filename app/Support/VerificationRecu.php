<?php

namespace App\Support;

use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Paiement;

/**
 * QR code imprimé sur chaque reçu : la page publique dit si le reçu est authentique et s'il a été annulé.
 * L'empreinte dépend du numéro et du montant : un reçu falsifié (autre montant) est refusé.
 */
final class VerificationRecu
{
    public static function empreinte(int $id, string $numero, int $montant): string
    {
        return substr(hash_hmac('sha256', "recu|$id|$numero|$montant", (string) config('app.key')), 0, 16);
    }

    public static function adresse(Paiement $paiement): string
    {
        return route('recu.verifier', [
            'paiement' => $paiement->id,
            'empreinte' => self::empreinte($paiement->id, (string) $paiement->numero, (int) $paiement->montant),
        ]);
    }

    /** @return array{etat: string, paiement?: Paiement, eleve?: ?Eleve, ecole?: ?Etablissement} */
    public static function verifier(int $id, string $empreinte): array
    {
        $paiement = Paiement::withoutGlobalScopes()->find($id);

        if (!$paiement || !hash_equals(self::empreinte($paiement->id, (string) $paiement->numero, (int) $paiement->montant), $empreinte)) {
            return ['etat' => 'invalide'];
        }

        return [
            'etat' => $paiement->estAnnule() ? 'annule' : 'valable',
            'paiement' => $paiement,
            'eleve' => Eleve::withoutGlobalScopes()->find($paiement->eleve_id),
            'ecole' => Etablissement::find($paiement->etablissement_id),
        ];
    }
}
