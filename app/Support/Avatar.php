<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Avatar par défaut aux initiales, dessiné par l'application : aucun nom n'est envoyé à un service externe. */
class Avatar
{
    public static function url(?string $nom): string
    {
        return route('avatar', ['initiales' => self::initiales($nom)]);
    }

    private static function initiales(?string $nom): string
    {
        $mots = preg_split('/[^A-Z0-9]+/', Str::upper(Str::ascii((string) $nom)), 2 + 1, PREG_SPLIT_NO_EMPTY);
        $initiales = count($mots) > 1 ? $mots[0][0] . $mots[1][0] : substr($mots[0] ?? '', 0, 2);

        return $initiales !== '' ? $initiales : 'X';
    }
}
