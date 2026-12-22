<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Cycle d'enseignement d'après le nom du niveau ou de la classe. */
class Cycle
{
    public const LIBELLES = ['maternelle' => 'Maternelle', 'primaire' => 'Primaire', 'college' => 'Collège', 'lycee' => 'Lycée'];

    public static function de(?string ...$textes): ?string
    {
        foreach ($textes as $texte) {
            if ($cycle = self::reconnaitre((string) $texte)) {
                return self::LIBELLES[$cycle];
            }
        }

        return null;
    }

    private static function reconnaitre(string $texte): ?string
    {
        $t = ' ' . preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($texte))) . ' ';

        return match (true) {
            trim($t) === '' => null,
            (bool) preg_match('/ (maternelle|petite section|moyenne section|grande section|ps|ms|gs|pre ?scolaire) /', $t) => 'maternelle',
            (bool) preg_match('/ (lycee|seconde|2nde|2de|premiere|1ere|1re|terminale|tle|term) /', $t) => 'lycee',
            (bool) preg_match('/ (college|sixieme|cinquieme|quatrieme|troisieme|6 ?e|5 ?e|4 ?e|3 ?e|6eme|5eme|4eme|3eme) /', $t) => 'college',
            (bool) preg_match('/ (primaire|cp|cp1|cp2|ce|ce1|ce2|cm|cm1|cm2|ci|sil|cours (preparatoire|elementaire|moyen)) /', $t) => 'primaire',
            default => null,
        };
    }
}
