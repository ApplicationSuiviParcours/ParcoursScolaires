<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Fonds des cartes scolaires (vagues, courbes, dégradés), dessinés en PNG.
 *
 * Le générateur de PDF rend mal les images vectorielles : les formes sont donc dessinées ici,
 * deux fois plus grandes, puis réduites pour lisser les bords. Les coordonnées sont en millimètres.
 * Chaque fond est gardé en cache : il ne dépend que du modèle, de la face et des deux couleurs.
 */
class FondCarte
{
    /** Modèles proposés aux écoles : clé => [nom, orientation]. */
    public const MODELES = [
        'classique' => ['Classique', 'horizontal'],
        'vagues' => ['Vagues', 'vertical'],
        'courbe' => ['Courbe', 'vertical'],
        'fluide' => ['Fluide', 'vertical'],
    ];

    /** À changer quand un dessin change, pour refaire les fonds en cache. */
    private const VERSION = 5;

    /**
     * Fond perdu, en mm : le fond dépasse de la carte de chaque côté,
     * pour qu'un léger décalage à la coupe ou au recto-verso ne laisse pas de liseré blanc.
     */
    public const FOND_PERDU = 2;

    private const PX_PAR_MM = 12;
    private const SURECHANTILLON = 2;

    private \GdImage $image;
    private float $echelle;
    private float $largeurMm = 54;
    private float $hauteurMm = 85.6;
    private int $largeurPx;
    private int $hauteurPx;

    public static function vertical(string $modele): bool
    {
        return (self::MODELES[$modele][1] ?? 'horizontal') === 'vertical';
    }

    /** Fond prêt à mettre dans src="…", ou null pour un modèle inconnu. */
    public static function enLigne(string $modele, string $face, string $c1, string $c2, bool $garder = true): ?string
    {
        if (!isset(self::MODELES[$modele])) {
            return null;
        }

        if (!$garder) {
            return 'data:image/png;base64,' . base64_encode((new self())->dessiner($modele, $face, $c1, $c2));
        }

        $chemin = 'cartes/fonds/' . md5(implode('|', [self::VERSION, $modele, $face, strtolower($c1), strtolower($c2)])) . '.png';
        $disque = Storage::disk(ImageDocument::DISQUE);

        if (!$disque->exists($chemin)) {
            $disque->put($chemin, (new self())->dessiner($modele, $face, $c1, $c2));
        }

        return 'data:image/png;base64,' . base64_encode((string) $disque->get($chemin));
    }

    /** Couleur d'accent par défaut : la couleur principale, tournée sur le cercle des couleurs. */
    public static function accentPar(string $c1): string
    {
        [$r, $g, $b] = self::rvb($c1);
        $max = max($r, $g, $b) / 255; $min = min($r, $g, $b) / 255;
        $l = ($max + $min) / 2; $d = $max - $min;
        $s = $d == 0 ? 0 : $d / (1 - abs(2 * $l - 1));
        $h = 0;
        if ($d != 0) {
            $rr = $r / 255; $gg = $g / 255; $bb = $b / 255;
            $h = match ($max) { $rr => fmod(($gg - $bb) / $d, 6), $gg => ($bb - $rr) / $d + 2, default => ($rr - $gg) / $d + 4 } * 60;
        }
        $h = fmod($h + 60, 360); // 60° vers le violet
        $s = max($s, 0.55); $l = min(max($l, 0.42), 0.55);
        $c = (1 - abs(2 * $l - 1)) * $s; $x = $c * (1 - abs(fmod($h / 60, 2) - 1)); $m = $l - $c / 2;
        [$r1, $g1, $b1] = match (intdiv((int) $h, 60)) { 0 => [$c, $x, 0], 1 => [$x, $c, 0], 2 => [0, $c, $x], 3 => [0, $x, $c], 4 => [$x, 0, $c], default => [$c, 0, $x] };

        return sprintf('#%02x%02x%02x', round(($r1 + $m) * 255), round(($g1 + $m) * 255), round(($b1 + $m) * 255));
    }

    /** Mélange de deux couleurs : 0 = la première, 1 = la seconde. */
    public static function melange(string $a, string $b, float $part): string
    {
        $x = self::rvb($a); $y = self::rvb($b);

        return sprintf('#%02x%02x%02x', ...array_map(fn ($i) => round($x[$i] + ($y[$i] - $x[$i]) * $part), [0, 1, 2]));
    }

    /** @return array{0:int,1:int,2:int} */
    private static function rvb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    // ------------------------------------------------------------------ dessin

    public function dessiner(string $modele, string $face, string $c1, string $c2): string
    {
        [$this->largeurMm, $this->hauteurMm] = self::vertical($modele) ? [54, 85.6] : [85.6, 54];
        $l = $this->largeurMm + 2 * self::FOND_PERDU;
        $h = $this->hauteurMm + 2 * self::FOND_PERDU;
        $this->echelle = self::PX_PAR_MM * self::SURECHANTILLON;
        $this->largeurPx = (int) round($l * $this->echelle);
        $this->hauteurPx = (int) round($h * $this->echelle);
        $this->image = imagecreatetruecolor($this->largeurPx, $this->hauteurPx);
        imagealphablending($this->image, true);

        $fonce = self::melange($c1, '#000000', 0.38);
        $clair = self::melange($c1, '#ffffff', 0.93);

        $this->{$modele . ucfirst($face)}($c1, $c2, $fonce, $clair);

        $final = imagecreatetruecolor((int) round($l * self::PX_PAR_MM), (int) round($h * self::PX_PAR_MM));
        imagecopyresampled($final, $this->image, 0, 0, 0, 0, imagesx($final), imagesy($final), $this->largeurPx, $this->hauteurPx);

        ob_start();
        imagepng($final, null, 6);

        return (string) ob_get_clean();
    }

    // --- Modèle « Classique » (horizontal) : volet coloré à bord courbe, photo ronde sur le volet

    private function classiqueRecto(string $c1, string $c2, string $fonce, string $clair): void
    {
        $this->fond('#ffffff');
        $this->forme([['M', 85.6, 54], ['L', 85.6, 41], ['C', 81, 44, 78, 50, 71, 54], ['Z']], [$clair, $clair], 'diagonale');
        $this->forme([['M', 85.6, 54], ['L', 85.6, 46.5], ['C', 82.5, 48.5, 80.5, 51.5, 77, 54], ['Z']], [$c2, $c1], 'diagonale');
        $this->forme([['M', 31, 0], ['C', 37, 15, 27, 37, 33.5, 54], ['L', 36, 54], ['C', 29.5, 37, 39.5, 15, 33.6, 0], ['Z']], [$c2, $c1], 'horizontale');
        $this->forme([['M', 0, 0], ['L', 31, 0], ['C', 37, 15, 27, 37, 33.5, 54], ['L', 0, 54], ['Z']], [$fonce, $c1], 'diagonale');
        $this->lignesVagues(3, 32, 54, '#ffffff', 0.1);
        $this->points(3.2, 3.2, 3, 3, '#ffffff', 0.35);
        $this->cercle(16, 20, 11.3, '#ffffff');
        $this->anneau(16, 20, 10.5, 0.3, $c2);
    }

    private function classiqueVerso(string $c1, string $c2, string $fonce, string $clair): void
    {
        $this->fond($clair);
        $this->anneau(0, 54, 18, 0.25, $c1, 0.22);
        $this->anneau(0, 54, 21, 0.25, $c1, 0.15);
        $this->forme([['M', 59.6, 0], ['C', 54.6, 16, 63.6, 37, 57.4, 54], ['L', 55, 54], ['C', 61.2, 37, 52.2, 16, 57.2, 0], ['Z']], [$c2, $c1], 'horizontale');
        $this->forme([['M', 85.6, 0], ['L', 59.6, 0], ['C', 54.6, 16, 63.6, 37, 57.4, 54], ['L', 85.6, 54], ['Z']], [$c1, $fonce], 'diagonale');
        $this->points(79, 46, 3, 3, '#ffffff', 0.35);
        $this->cercle(52, 5, 1.1, $c2);
    }

    // --- Modèle « Vagues » : bandeau sombre ondulé, photo ronde sur la vague, coins colorés

    private function vaguesRecto(string $c1, string $c2, string $fonce, string $clair): void
    {
        $this->fond('#ffffff');
        $bandeau = [['M', 0, 0], ['L', 54, 0], ['L', 54, 41], ['C', 49, 47, 43, 47, 39, 43], ['C', 35, 39, 19, 39, 15, 43], ['C', 11, 47, 5, 47, 0, 41], ['Z']];
        $this->forme($bandeau, [$fonce, $c1], 'diagonale');
        $this->lignesVagues(4, 30, 54, '#ffffff', 0.13);
        $this->points(44, 4, 4, 3, '#ffffff', 0.45);
        $this->points(4, 27, 3, 4, '#ffffff', 0.35);
        $this->cercle(27, 38, 14.6, '#ffffff');
        $this->anneau(27, 38, 13.6, 0.35, $c2);
        $this->forme([['M', 0, 71], ['C', 6, 70, 10, 77, 13, 85.6], ['L', 0, 85.6], ['Z']], [$c1, $c2], 'diagonale');
        $this->forme([['M', 54, 71], ['C', 48, 72, 44, 79, 41, 85.6], ['L', 54, 85.6], ['Z']], [$c2, $c1], 'diagonale');
    }

    private function vaguesVerso(string $c1, string $c2, string $fonce, string $clair): void
    {
        $this->fond('#ffffff');
        $bandeau = [['M', 0, 85.6], ['L', 0, 53], ['C', 5, 47, 11, 47, 15, 51], ['C', 19, 55, 35, 55, 39, 51], ['C', 43, 47, 49, 47, 54, 53], ['L', 54, 85.6], ['Z']];
        $this->forme($bandeau, [$c1, $fonce], 'diagonale');
        $this->lignesVagues(3, 62, 85.6, '#ffffff', 0.12);
        $this->points(4, 77, 3, 3, '#ffffff', 0.35);
        $this->points(45, 76, 3, 3, '#ffffff', 0.35);
        $this->forme([['M', 0, 0], ['L', 9, 0], ['C', 7, 4, 3, 6, 0, 6], ['Z']], [$c2, $c1], 'diagonale');
        $this->forme([['M', 54, 0], ['L', 45, 0], ['C', 47, 4, 51, 6, 54, 6], ['Z']], [$c1, $c2], 'diagonale');
    }

    // --- Modèle « Courbe » : haut coloré découpé par une grande courbe, ruban d'accent

    private function courbeRecto(string $c1, string $c2, string $fonce, string $clair): void
    {
        $this->fond('#ffffff');
        $this->forme([['M', 0, 0], ['L', 54, 0], ['L', 54, 19], ['C', 40, 33, 20, 15, 0, 31], ['Z']], [$fonce, $c1], 'horizontale');
        $this->forme([['M', 0, 31], ['C', 20, 15, 40, 33, 54, 19], ['L', 54, 22.5], ['C', 40, 36.5, 20, 18.5, 0, 34.5], ['Z']], [$c2, $c1], 'horizontale');
        $this->cercle(27, 30, 14.4, '#ffffff');
        $this->anneau(27, 30, 13.5, 0.3, $c1);
        $this->forme([['M', 0, 85.6], ['L', 0, 81], ['C', 18, 75, 36, 86, 54, 79], ['L', 54, 85.6], ['Z']], [$c1, $fonce], 'horizontale');
        $this->forme([['M', 0, 81], ['C', 18, 75, 36, 86, 54, 79], ['L', 54, 77.6], ['C', 36, 84.6, 18, 73.6, 0, 79.6], ['Z']], [$c2, $c2], 'horizontale');
    }

    private function courbeVerso(string $c1, string $c2, string $fonce, string $clair): void
    {
        $this->fond('#ffffff');
        $this->forme([['M', 54, 0], ['L', 30, 0], ['C', 38, 6, 46, 3, 54, 10], ['Z']], [$c2, $c1], 'horizontale');
        $this->forme([['M', 0, 85.6], ['L', 0, 62], ['C', 18, 50, 36, 72, 54, 56], ['L', 54, 85.6], ['Z']], [$c1, $fonce], 'diagonale');
        $this->forme([['M', 0, 62], ['C', 18, 50, 36, 72, 54, 56], ['L', 54, 53], ['C', 36, 69, 18, 47, 0, 59], ['Z']], [$c2, $c1], 'horizontale');
    }

    // --- Modèle « Fluide » : fond clair, formes fluides dans les coins, arcs fins

    private function fluideRecto(string $c1, string $c2, string $fonce, string $clair): void
    {
        $this->fond($clair);
        $this->anneau(54, 34, 27, 0.25, $c1, 0.25);
        $this->anneau(54, 34, 30, 0.25, $c1, 0.18);
        $this->forme([['M', 0, 0], ['L', 54, 0], ['L', 54, 20], ['C', 48, 18.5, 44, 13.5, 36, 14.5], ['C', 28, 15.5, 23, 11, 15, 12.5], ['C', 9, 13.5, 4, 10.5, 0, 12], ['Z']], [$c1, $c2], 'diagonale');
        $this->forme([['M', 0, 85.6], ['L', 0, 69], ['C', 6, 70, 9, 75, 16, 77], ['C', 23, 79, 26, 82, 30, 85.6], ['Z']], [$c2, $c1], 'diagonale');
        $this->forme([['M', 54, 85.6], ['L', 54, 75], ['C', 50, 77, 48, 82, 43, 85.6], ['Z']], [$c1, $fonce], 'diagonale');
        $this->cercle(6, 20, 1.4, $c2);
        $this->cercle(6, 66, 1.2, $c1, 0.7);
        $this->cercle(27, 30, 14.4, '#ffffff');
        $this->anneau(27, 30, 13.5, 0.3, $c1);
    }

    private function fluideVerso(string $c1, string $c2, string $fonce, string $clair): void
    {
        $this->fond($clair);
        $this->anneau(0, 50, 27, 0.25, $c1, 0.22);
        $this->anneau(0, 50, 30, 0.25, $c1, 0.15);
        $this->forme([['M', 0, 0], ['L', 22, 0], ['C', 20, 5, 13, 6, 9, 10], ['C', 6, 13, 3, 13, 0, 14], ['Z']], [$c2, $c1], 'diagonale');
        $this->forme([['M', 54, 85.6], ['L', 54, 66], ['C', 48, 68, 46, 74, 39, 76], ['C', 32, 78, 30, 82, 26, 85.6], ['Z']], [$c1, $c2], 'diagonale');
        $this->cercle(49, 8, 1.4, $c1, 0.8);
    }

    // ------------------------------------------------------------------ outils

    private function couleur(\GdImage $image, string $hex, float $opacite = 1): int
    {
        [$r, $g, $b] = self::rvb($hex);

        return imagecolorallocatealpha($image, $r, $g, $b, (int) round(127 * (1 - $opacite)));
    }

    private function fond(string $hex): void
    {
        imagefilledrectangle($this->image, 0, 0, $this->largeurPx, $this->hauteurPx, $this->couleur($this->image, $hex));
    }

    /** Longueur en mm vers des pixels. */
    private function px(float $mm): int
    {
        return (int) round($mm * $this->echelle);
    }

    /** Position sur la carte (mm) vers des pixels du dessin, qui a le fond perdu autour. */
    private function pos(float $mm): int
    {
        return $this->px($mm + self::FOND_PERDU);
    }

    /** Un point posé sur un bord de la carte est repoussé jusqu'au bout du fond perdu. */
    private function auBord(float $v, float $max): float
    {
        return $v <= 0 ? -self::FOND_PERDU : ($v >= $max ? $max + self::FOND_PERDU : $v);
    }

    /**
     * Chemin (M, L, C cubique, Z) transformé en liste de points en pixels.
     *
     * @return list<int>
     */
    private function points_chemin(array $chemin): array
    {
        $points = []; $x = $y = 0;
        foreach ($chemin as $c) {
            switch ($c[0]) {
                case 'M': case 'L':
                    [$x, $y] = [$c[1], $c[2]];
                    array_push($points, $this->pos($this->auBord($x, $this->largeurMm)), $this->pos($this->auBord($y, $this->hauteurMm)));
                    break;
                case 'C':
                    for ($i = 1; $i <= 24; $i++) {
                        $t = $i / 24; $u = 1 - $t;
                        $px = $u ** 3 * $x + 3 * $u * $u * $t * $c[1] + 3 * $u * $t * $t * $c[3] + $t ** 3 * $c[5];
                        $py = $u ** 3 * $y + 3 * $u * $u * $t * $c[2] + 3 * $u * $t * $t * $c[4] + $t ** 3 * $c[6];
                        $fin = $i === 24;
                        array_push($points,
                            $this->pos($fin ? $this->auBord($px, $this->largeurMm) : $px),
                            $this->pos($fin ? $this->auBord($py, $this->hauteurMm) : $py));
                    }
                    [$x, $y] = [$c[5], $c[6]];
                    break;
            }
        }

        return $points;
    }

    /**
     * Forme pleine, en dégradé de deux couleurs.
     * Le dégradé est peint sur un calque, puis seul l'intérieur de la forme est recopié.
     */
    private function forme(array $chemin, array $couleurs, string $sens, float $opacite = 1): void
    {
        $points = $this->points_chemin($chemin);
        $l = $this->largeurPx; $h = $this->hauteurPx;

        $calque = imagecreatetruecolor($l, $h);
        [$a, $b] = $couleurs;
        $pas = 6;
        if ($sens === 'horizontale') {
            for ($x = 0; $x < $l; $x += $pas) {
                imagefilledrectangle($calque, $x, 0, $x + $pas, $h, $this->couleur($calque, self::melange($a, $b, $x / $l)));
            }
        } else {
            // diagonale : bandes à 45°, du coin haut-gauche au coin bas-droit
            $total = $l + $h;
            for ($k = 0; $k < $total; $k += $pas) {
                $c = $this->couleur($calque, self::melange($a, $b, $k / $total));
                imagefilledpolygon($calque, [$k, 0, $k + $pas, 0, $k + $pas - $h, $h, $k - $h, $h], $c);
            }
        }

        // Pochoir : l'extérieur de la forme devient une couleur « transparente » du calque
        $exterieur = imagecolorallocate($calque, 1, 2, 3);
        $pochoir = imagecreatetruecolor($l, $h);
        imagefilledrectangle($pochoir, 0, 0, $l, $h, imagecolorallocate($pochoir, 1, 2, 3));
        $interieur = imagecolorallocate($pochoir, 3, 2, 1);
        imagefilledpolygon($pochoir, $points, $interieur);
        imagecolortransparent($pochoir, $interieur);
        imagecopy($calque, $pochoir, 0, 0, 0, 0, $l, $h);
        imagecolortransparent($calque, $exterieur);

        $opacite >= 1
            ? imagecopy($this->image, $calque, 0, 0, 0, 0, $l, $h)
            : imagecopymerge($this->image, $calque, 0, 0, 0, 0, $l, $h, (int) round($opacite * 100));
    }

    private function cercle(float $x, float $y, float $rayon, string $hex, float $opacite = 1): void
    {
        imagefilledellipse($this->image, $this->pos($x), $this->pos($y), $this->px(2 * $rayon), $this->px(2 * $rayon), $this->couleur($this->image, $hex, $opacite));
    }

    private function anneau(float $x, float $y, float $rayon, float $epaisseur, string $hex, float $opacite = 1): void
    {
        imagesetthickness($this->image, max(1, $this->px($epaisseur)));
        imagearc($this->image, $this->pos($x), $this->pos($y), $this->px(2 * $rayon), $this->px(2 * $rayon), 0, 360, $this->couleur($this->image, $hex, $opacite));
        imagesetthickness($this->image, 1);
    }

    /** Petits points en grille, comme une trame décorative. */
    private function points(float $x, float $y, int $colonnes, int $rangees, string $hex, float $opacite): void
    {
        for ($i = 0; $i < $colonnes; $i++) {
            for ($j = 0; $j < $rangees; $j++) {
                $this->cercle($x + $i * 1.6, $y + $j * 1.6, 0.32, $hex, $opacite);
            }
        }
    }

    /** Lignes ondulées fines dans un bandeau. */
    private function lignesVagues(int $nombre, float $haut, float $bas, string $hex, float $opacite): void
    {
        imagesetthickness($this->image, max(1, $this->px(0.22)));
        $c = $this->couleur($this->image, $hex, $opacite);
        for ($n = 0; $n < $nombre; $n++) {
            $base = $haut + ($bas - $haut) * ($n + 0.5) / $nombre - ($bas - $haut) * 0.35;
            $precedent = null;
            for ($x = -self::FOND_PERDU; $x <= $this->largeurMm + self::FOND_PERDU; $x += 0.6) {
                $y = $base + 3.2 * sin(($x / $this->largeurMm) * 2 * M_PI * 1.2 + $n * 1.3) + 1.2 * sin(($x / $this->largeurMm) * 2 * M_PI * 3 + $n);
                $point = [$this->pos($x), $this->pos($y)];
                if ($precedent) {
                    imageline($this->image, $precedent[0], $precedent[1], $point[0], $point[1], $c);
                }
                $precedent = $point;
            }
        }
        imagesetthickness($this->image, 1);
    }
}
