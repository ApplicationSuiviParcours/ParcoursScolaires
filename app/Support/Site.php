<?php

namespace App\Support;

/** Coordonnées du site de présentation, prêtes à afficher pour des visiteurs de tous les pays. */
class Site
{
    /**
     * Numéros de SITE_TELEPHONE, séparés par « / » ou « , ».
     * Un numéro local reçoit l'indicatif du pays (SITE_INDICATIF, 242 par défaut).
     *
     * @return list<array{affiche: string, lien: string}>
     */
    public static function telephones(): array
    {
        $numeros = preg_split('#[/,;]#', (string) config('site.telephone'));

        return collect($numeros)
            ->map(fn ($n) => self::international(trim($n)))
            ->filter()
            ->values()
            ->all();
    }

    /** Lien WhatsApp (https://wa.me/…), ou null si aucun numéro n'est renseigné. */
    public static function whatsapp(): ?string
    {
        $numero = self::international(trim((string) config('site.whatsapp')));

        return $numero ? 'https://wa.me/' . ltrim($numero['lien'], '+') : null;
    }

    /** @return array{affiche: string, lien: string}|null */
    private static function international(string $saisi): ?array
    {
        $chiffres = preg_replace('/\D/', '', $saisi);
        if (strlen($chiffres) < 6) {
            return null;
        }

        $indicatif = preg_replace('/\D/', '', (string) config('site.indicatif', '242'));

        if (str_starts_with($saisi, '+') || str_starts_with($chiffres, '00')) {
            // Déjà au format international
            $chiffres = str_starts_with($saisi, '+') ? $chiffres : substr($chiffres, 2);

            return ['affiche' => '+' . $chiffres, 'lien' => '+' . $chiffres];
        }

        // Numéro local à 9 chiffres (Congo : 06 705 42 07) : regroupé pour la lecture
        $local = strlen($chiffres) === 9
            ? preg_replace('/^(\d{2})(\d{3})(\d{2})(\d{2})$/', '$1 $2 $3 $4', $chiffres)
            : trim(preg_replace('/\s+/', ' ', $saisi));

        return ['affiche' => "+$indicatif $local", 'lien' => "+$indicatif$chiffres"];
    }
}
