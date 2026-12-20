<?php

namespace App\Support;

/** Montants entiers en toutes lettres, en français. */
class NombreEnLettres
{
    private const UNITES = ['zéro', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf', 'dix', 'onze', 'douze',
        'treize', 'quatorze', 'quinze', 'seize', 'dix-sept', 'dix-huit', 'dix-neuf'];

    private const DIZAINES = [2 => 'vingt', 3 => 'trente', 4 => 'quarante', 5 => 'cinquante', 6 => 'soixante'];

    public static function convertir(int $nombre): string
    {
        if ($nombre < 0) {
            return 'moins ' . self::convertir(-$nombre);
        }

        if ($nombre < 1000) {
            return self::centaines($nombre, true);
        }

        $mots = [];

        foreach ([1_000_000_000 => 'milliard', 1_000_000 => 'million'] as $valeur => $nom) {
            if ($nombre >= $valeur) {
                $n = intdiv($nombre, $valeur);
                $mots[] = self::convertir($n) . " $nom" . ($n > 1 ? 's' : '');
                $nombre %= $valeur;
            }
        }

        if ($nombre >= 1000) {
            $n = intdiv($nombre, 1000);
            // « mille » est invariable, et cent ou vingt ne prennent pas de s devant lui.
            $mots[] = $n === 1 ? 'mille' : self::centaines($n, false) . ' mille';
            $nombre %= 1000;
        }

        if ($nombre > 0) {
            $mots[] = self::centaines($nombre, true);
        }

        return implode(' ', $mots);
    }

    private static function centaines(int $n, bool $final): string
    {
        if ($n < 100) {
            return self::dizaines($n, $final);
        }

        $c = intdiv($n, 100);
        $reste = $n % 100;
        $mot = ($c > 1 ? self::UNITES[$c] . ' ' : '') . 'cent';

        return $reste ? "$mot " . self::dizaines($reste, $final) : $mot . ($c > 1 && $final ? 's' : '');
    }

    private static function dizaines(int $n, bool $final): string
    {
        if ($n < 20) {
            return self::UNITES[$n];
        }

        if ($n >= 80) {
            return $n === 80 ? 'quatre-vingt' . ($final ? 's' : '') : 'quatre-vingt-' . self::UNITES[$n - 80];
        }

        if ($n >= 70) {
            return $n === 71 ? 'soixante et onze' : 'soixante-' . self::UNITES[$n - 60];
        }

        $mot = self::DIZAINES[intdiv($n, 10)];

        return match ($n % 10) {
            0 => $mot,
            1 => "$mot et un",
            default => "$mot-" . self::UNITES[$n % 10],
        };
    }
}
