<?php

namespace Tests\Unit;

use App\Support\Palette;
use PHPUnit\Framework\TestCase;

class PaletteTest extends TestCase
{
    private function luminance(string $rgb): float
    {
        $c = array_map(function ($v) {
            $v = $v / 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, array_map('intval', explode(' ', $rgb)));

        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

    private function contraste(string $a, string $b): float
    {
        [$x, $y] = [$this->luminance($a), $this->luminance($b)];

        return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
    }

    public function test_un_texte_blanc_reste_lisible_sur_les_boutons_quelle_que_soit_la_couleur(): void
    {
        foreach (['#1e40af', '#facc15', '#22c55e', '#06b6d4', '#ec4899', '#ffffff', '#000000'] as $couleur) {
            $n = Palette::nuances($couleur);
            $this->assertCount(11, $n);
            $this->assertGreaterThanOrEqual(4.5, $this->contraste('255 255 255', $n[600]), "blanc sur 600 pour $couleur");
            $this->assertGreaterThanOrEqual(4.5, $this->contraste($n[700], $n[50]), "700 sur 50 pour $couleur");
        }
    }

    public function test_une_couleur_mal_ecrite_donne_la_couleur_par_defaut(): void
    {
        $this->assertSame(Palette::nuances(Palette::DEFAUT), Palette::nuances('bleu'));
        $this->assertFalse(Palette::valide('#12345'));
        $this->assertStringStartsWith(':root{--p-50:', Palette::css(null));
    }
}
