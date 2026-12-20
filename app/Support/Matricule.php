<?php

namespace App\Support;

use App\Models\Etablissement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Matricules uniques sur toute la plateforme, car ils servent à se connecter :
 * PRÉFIXE DE L'ÉCOLE - [type] ANNÉE LETTRE NUMÉRO, par exemple CSM-2026B0003 ou CSM-PAR2026K0012.
 */
class Matricule
{
    /** @param string $type '' pour un élève, 'ENS' pour un enseignant, 'PAR' pour un parent */
    public static function generer(string $table, string $type, ?string $nom): string
    {
        $id = app(EtablissementCourant::class)->pourCreation()
            ?? throw new \LogicException('Établissement non précisé pour générer un matricule.');

        $prefixe = Etablissement::query()->findOrFail($id)->prefixe_matricule;
        $annee = date('Y');

        $lettre = strtoupper(substr(Str::ascii(trim((string) $nom)), 0, 1));
        $lettre = preg_match('/^[A-Z]$/', $lettre) ? $lettre : 'X';

        $numero = self::dernierNumero($table, $type, $annee, $id);

        do {
            $matricule = "$prefixe-$type$annee$lettre" . str_pad((string) ++$numero, 4, '0', STR_PAD_LEFT);
        } while (DB::table($table)->where('matricule', $matricule)->exists());

        return $matricule;
    }

    /**
     * La suite continue après les anciens matricules sans préfixe (2026B0003).
     */
    private static function dernierNumero(string $table, string $type, string $annee, int $etablissementId): int
    {
        return (int) DB::table($table)
            ->where('etablissement_id', $etablissementId)
            ->where('matricule', 'like', "%$type$annee%")
            ->pluck('matricule')
            ->map(fn ($m) => preg_match("/^(?:[A-Z0-9]+-)?$type$annee" . '[A-Z](\d{4,})$/', $m, $r) ? (int) $r[1] : 0)
            ->max();
    }
}
