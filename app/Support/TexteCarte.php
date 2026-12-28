<?php

namespace App\Support;

/**
 * Taille de police qui fait tenir un texte sur une ligne d'une carte scolaire.
 *
 * Estimation d'après la largeur moyenne des lettres de la police des PDF (DejaVu Sans) ;
 * à la taille minimale, un texte encore trop long passe simplement à la ligne.
 */
final class TexteCarte
{
    /** Largeur moyenne d'une lettre, en part de la taille de la police. */
    private const LARGEUR_LETTRE = ['gras' => 0.66, 'normal' => 0.58];

    private const MM_PAR_POINT = 25.4 / 72;

    public static function taille(?string $texte, float $largeurMm, float $max, float $min = 4.8, bool $gras = true): float
    {
        $lettres = max(1, mb_strlen(trim((string) $texte)));
        $taille = $largeurMm / ($lettres * self::LARGEUR_LETTRE[$gras ? 'gras' : 'normal'] * self::MM_PAR_POINT);

        return round(max($min, min($max, $taille)), 1);
    }
}
