<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class AvatarController extends Controller
{
    private const TAILLE = 128;

    /** PNG et non SVG : l'application mobile n'affiche pas le SVG. */
    public function __invoke(string $initiales): Response
    {
        $police = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf');
        $corps = 38;

        $image = imagecreatetruecolor(self::TAILLE, self::TAILLE);
        imagefill($image, 0, 0, imagecolorallocate($image, 0xEB, 0xF4, 0xFF));

        $cadre = imagettfbbox($corps, 0, $police, $initiales);
        $x = (int) ((self::TAILLE - ($cadre[2] - $cadre[0])) / 2 - $cadre[0]);
        $y = (int) ((self::TAILLE - ($cadre[1] - $cadre[7])) / 2 - $cadre[7]);
        imagettftext($image, $corps, 0, $x, $y, imagecolorallocate($image, 0x7F, 0x9C, 0xF5), $police, $initiales);

        ob_start();
        imagepng($image);

        return response(ob_get_clean(), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
