<?php

namespace App\Support;

/**
 * Tire d'une seule couleur (celle de l'école) les onze nuances utilisées par l'interface,
 * du très clair (50) au très foncé (950).
 *
 * Le calcul se fait en OKLCH : la clarté de chaque nuance est fixe, la teinte reste celle de l'école.
 * Ainsi un texte blanc reste lisible sur la nuance 600, quelle que soit la couleur choisie.
 */
final class Palette
{
    public const DEFAUT = '#1e40af';

    /** Clarté visée pour chaque nuance. */
    private const CLARTES = [
        50 => 0.975, 100 => 0.945, 200 => 0.895, 300 => 0.82, 400 => 0.72, 500 => 0.62,
        600 => 0.53, 700 => 0.46, 800 => 0.39, 900 => 0.33, 950 => 0.25,
    ];

    /** Part de la saturation gardée : les nuances très claires et très foncées sont plus douces. */
    private const SATURATIONS = [
        50 => 0.22, 100 => 0.38, 200 => 0.6, 300 => 0.8, 400 => 0.95, 500 => 1.0,
        600 => 1.0, 700 => 0.92, 800 => 0.82, 900 => 0.7, 950 => 0.55,
    ];

    public static function valide(?string $hex): bool
    {
        return is_string($hex) && preg_match('/^#[0-9a-f]{6}$/i', $hex) === 1;
    }

    /**
     * @return array<int, string> nuance => « r g b », prêt pour une variable CSS
     */
    public static function nuances(?string $hex): array
    {
        $hex = self::valide($hex) ? $hex : self::DEFAUT;
        [, $c, $h] = self::versOklch(self::versRgb($hex));

        // Une couleur grise donne une palette grise ; sinon la saturation est ramenée dans une plage lisible.
        $c = $c < 0.04 ? $c : min(max($c, 0.09), 0.2);

        $nuances = [];
        foreach (self::CLARTES as $nuance => $l) {
            $nuances[$nuance] = implode(' ', self::versRgbDansGamme($l, $c * self::SATURATIONS[$nuance], $h));
        }

        return $nuances;
    }

    /** Bloc CSS à placer dans <head>. */
    public static function css(?string $hex): string
    {
        $lignes = [];
        foreach (self::nuances($hex) as $nuance => $rgb) {
            $lignes[] = "--p-$nuance:$rgb";
        }

        return ':root{' . implode(';', $lignes) . '}';
    }

    /** Couleur en hexadécimal d'une nuance, pour les documents ou la fiche de l'école. */
    public static function hex(?string $hex, int $nuance): string
    {
        $rgb = array_map('intval', explode(' ', self::nuances($hex)[$nuance] ?? '0 0 0'));

        return sprintf('#%02x%02x%02x', ...$rgb);
    }

    // --- Conversions -------------------------------------------------------

    /** @return array{float, float, float} rouge, vert, bleu entre 0 et 1 */
    private static function versRgb(string $hex): array
    {
        return array_map(fn ($i) => hexdec(substr($hex, $i, 2)) / 255, [1, 3, 5]);
    }

    /** @return array{float, float, float} clarté, saturation, teinte en degrés */
    private static function versOklch(array $rgb): array
    {
        [$r, $g, $b] = array_map(fn ($v) => $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4, $rgb);

        $l = 0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b;
        $m = 0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b;
        $s = 0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b;
        [$l, $m, $s] = array_map(fn ($v) => $v ** (1 / 3), [$l, $m, $s]);

        $L = 0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s;
        $A = 1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s;
        $B = 0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s;

        return [$L, sqrt($A * $A + $B * $B), fmod(rad2deg(atan2($B, $A)) + 360, 360)];
    }

    /** @return array{float, float, float}|null rouge, vert, bleu linéaires, null hors de l'écran */
    private static function depuisOklch(float $L, float $C, float $H): ?array
    {
        $A = $C * cos(deg2rad($H));
        $B = $C * sin(deg2rad($H));

        $l = ($L + 0.3963377774 * $A + 0.2158037573 * $B) ** 3;
        $m = ($L - 0.1055613458 * $A - 0.0638541728 * $B) ** 3;
        $s = ($L - 0.0894841775 * $A - 1.2914855480 * $B) ** 3;

        $rgb = [
            4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
            -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
            -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
        ];

        foreach ($rgb as $v) {
            if ($v < -0.0005 || $v > 1.0005) {
                return null;
            }
        }

        return $rgb;
    }

    /** Réduit la saturation jusqu'à obtenir une couleur affichable. @return array{int, int, int} */
    private static function versRgbDansGamme(float $L, float $C, float $H): array
    {
        $rgb = null;
        for ($essai = $C; $rgb === null && $essai >= 0; $essai -= 0.004) {
            $rgb = self::depuisOklch($L, max($essai, 0), $H);
        }
        $rgb ??= self::depuisOklch($L, 0, $H);

        return array_map(function ($v) {
            $v = min(max($v, 0), 1);
            $v = $v <= 0.0031308 ? 12.92 * $v : 1.055 * $v ** (1 / 2.4) - 0.055;

            return (int) round($v * 255);
        }, $rgb);
    }
}
