<?php

namespace App\Support;

/**
 * Classes de style partagées par les pièces communes de l'interface (resources/views/components/ui)
 * et par les en-têtes de page transformés (EnteteDePage) : un seul endroit pour les changer.
 */
final class Ui
{
    private const BASE_BOUTON = 'inline-flex items-center justify-center gap-2 rounded-full text-sm font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900 disabled:cursor-not-allowed disabled:opacity-60';

    public const BOUTONS = [
        'principal' => 'bg-primary-600 px-5 py-2.5 text-white shadow-sm hover:bg-primary-700 dark:bg-primary-500 dark:hover:bg-primary-400 dark:text-white',
        'secondaire' => 'border border-gray-300 bg-white px-5 py-2.5 text-gray-700 shadow-sm hover:bg-gray-50 dark:border-white/15 dark:bg-white/5 dark:text-gray-200 dark:hover:bg-white/10',
        'discret' => 'px-3 py-2 text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-white/10 dark:hover:text-white',
        'danger' => 'bg-red-600 px-5 py-2.5 text-white shadow-sm hover:bg-red-700 dark:bg-red-600 dark:hover:bg-red-500',
    ];

    public static function bouton(string $genre = 'principal', string $taille = 'normal'): string
    {
        $classes = self::BASE_BOUTON . ' ' . (self::BOUTONS[$genre] ?? self::BOUTONS['principal']);

        return $taille === 'petit' ? str_replace(['px-5 py-2.5', 'px-3 py-2'], ['px-3.5 py-1.5 text-xs', 'px-2.5 py-1.5 text-xs'], $classes) : $classes;
    }

    public const CHAMP = 'block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder:text-gray-400 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-white/15 dark:bg-white/5 dark:text-gray-100';

    /** Pages d'accès (connexion, mot de passe) : champ souligné et bouton pilule en dégradé. */
    public const CHAMP_ACCES = 'peer block w-full border-0 border-b-2 border-gray-200 bg-transparent px-0 py-2 pr-9 text-base text-gray-900 placeholder:text-gray-300 focus:border-primary-500 focus:outline-none focus:ring-0 dark:border-white/15 dark:text-gray-100 dark:placeholder:text-gray-600 dark:focus:border-primary-400';

    public const BOUTON_ACCES = 'inline-flex w-full items-center justify-center gap-2 bg-gradient-to-r from-primary-400 to-primary-600 px-6 py-3.5 text-sm font-semibold text-white shadow-lg shadow-primary-500/30 transition hover:from-primary-500 hover:to-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:shadow-primary-900/40 dark:focus-visible:ring-offset-gray-900';

    /** Tableaux de liste : <table class="Ui::TABLEAU"><thead class="Ui::TETE">… <th class="Ui::TH">… <tbody class="Ui::LIGNES">… <td class="Ui::TD"> */
    public const TABLEAU = 'w-full text-left text-sm text-gray-700 dark:text-gray-300';

    public const TETE = 'bg-gray-50 text-xs font-medium uppercase tracking-wide text-gray-500 dark:bg-white/5 dark:text-gray-400';

    public const TH = 'whitespace-nowrap px-4 py-3 first:pl-5 last:pr-5';

    public const LIGNES = 'divide-y divide-gray-100 dark:divide-white/5';

    public const TD = 'px-4 py-3 first:pl-5 last:pr-5';

    public const ETIQUETTE = 'mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300';

    public const CARTE = 'rounded-2xl border border-gray-200/70 bg-white shadow-sm dark:border-white/10 dark:bg-[#161b22]';
}
