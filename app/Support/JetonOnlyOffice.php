<?php

namespace App\Support;

/**
 * Jetons JWT (HS256) échangés avec le serveur OnlyOffice : ils prouvent que la configuration
 * de l'éditeur vient de GEST'PARC, et que l'avis d'enregistrement vient bien d'OnlyOffice.
 */
final class JetonOnlyOffice
{
    public static function signer(array $contenu, string $secret): string
    {
        $entete = self::base64(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $corps = self::base64(json_encode($contenu, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return "$entete.$corps." . self::base64(hash_hmac('sha256', "$entete.$corps", $secret, true));
    }

    /** Contenu du jeton, ou null s'il est mal formé, mal signé ou expiré. */
    public static function lire(string $jeton, string $secret): ?array
    {
        $parties = explode('.', $jeton);

        if ($secret === '' || count($parties) !== 3) {
            return null;
        }

        [$entete, $corps, $signature] = $parties;
        $infos = json_decode((string) self::decoder($entete), true);

        if (($infos['alg'] ?? null) !== 'HS256') {
            return null;
        }

        if (!hash_equals(self::base64(hash_hmac('sha256', "$entete.$corps", $secret, true)), $signature)) {
            return null;
        }

        $contenu = json_decode((string) self::decoder($corps), true);

        if (!is_array($contenu) || (isset($contenu['exp']) && $contenu['exp'] < time())) {
            return null;
        }

        return $contenu;
    }

    private static function base64(string $texte): string
    {
        return rtrim(strtr(base64_encode($texte), '+/', '-_'), '=');
    }

    private static function decoder(string $texte): string|false
    {
        return base64_decode(strtr($texte, '-_', '+/') . str_repeat('=', (4 - strlen($texte) % 4) % 4), true);
    }
}
