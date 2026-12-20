<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Images des documents (logo, cachet, signature).
 *
 * Elles restent sur le disque privé et sont intégrées dans le document : une adresse
 * publique permettrait de récupérer la signature pour fabriquer de faux documents.
 */
class ImageDocument
{
    public const DISQUE = 'local';

    private const COTE_MAX = 600;

    /** Réduit l'image, la convertit en PNG et renvoie son chemin, ou null si elle est illisible. */
    public static function enregistrer(UploadedFile $fichier, string $dossier, string $nom): ?string
    {
        $source = @imagecreatefromstring((string) file_get_contents($fichier->getRealPath()));

        if ($source === false) {
            return null;
        }

        $largeur = imagesx($source);
        $hauteur = imagesy($source);
        $echelle = min(1, self::COTE_MAX / max($largeur, $hauteur));
        $l = max(1, (int) round($largeur * $echelle));
        $h = max(1, (int) round($hauteur * $echelle));

        $image = imagecreatetruecolor($l, $h);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 255, 255, 255, 127));
        imagecopyresampled($image, $source, 0, 0, 0, 0, $l, $h, $largeur, $hauteur);

        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();

        $chemin = "$dossier/$nom-" . Str::random(12) . '.png';

        return Storage::disk(self::DISQUE)->put($chemin, $png) ? $chemin : null;
    }

    /** Image prête à mettre dans src="…", à l'écran comme dans un PDF. */
    public static function enLigne(?string $chemin, string $disque = self::DISQUE): ?string
    {
        if (!$chemin || !Storage::disk($disque)->exists($chemin)) {
            return null;
        }

        $type = Storage::disk($disque)->mimeType($chemin) ?: 'image/png';

        return "data:$type;base64," . base64_encode((string) Storage::disk($disque)->get($chemin));
    }
}
