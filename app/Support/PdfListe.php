<?php

namespace App\Support;

use Illuminate\Http\Exceptions\HttpResponseException;

/** Un PDF de plusieurs milliers de lignes épuise la mémoire du serveur : au-delà de la limite, on propose Excel. */
class PdfListe
{
    public const MAXIMUM = 300;

    public static function verifier(int $lignes, string $conseil): void
    {
        if ($lignes > self::MAXIMUM) {
            throw new HttpResponseException(back()->with('error', "Ce PDF aurait $lignes lignes, la limite est de " . self::MAXIMUM . ". $conseil"));
        }
    }
}
