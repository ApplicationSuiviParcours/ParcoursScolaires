<?php

namespace App\Support;

/** Coordonnées du site de présentation, prêtes à afficher pour des visiteurs de tous les pays. */
class Site
{
    /** Boutons du site : angles droits, comme les pages de connexion. */
    public const BOUTON = 'group inline-flex items-center justify-center gap-2 bg-gray-950 px-6 py-3.5 text-sm font-semibold text-white transition duration-300 hover:bg-primary-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:bg-white dark:text-gray-950 dark:hover:bg-primary-300';

    /** Titre de section : une seule taille pour tout le site */
    public const TITRE = 'text-3xl font-semibold leading-tight tracking-tight sm:text-4xl sm:leading-[1.15] lg:text-[2.75rem]';

    public const BOUTON_CONTOUR = 'group inline-flex items-center justify-center gap-2 border border-gray-300 px-6 py-3.5 text-sm font-semibold text-gray-900 transition duration-300 hover:border-gray-950 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-white/20 dark:text-white dark:hover:border-white';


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
