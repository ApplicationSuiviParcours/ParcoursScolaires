<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Transforme les anciennes bannières de page (dégradé, bulles, vague…)
 * en un en-tête sobre et identique partout : fil d'Ariane, sous-titre, boutons.
 *
 * Les pages gardent leur section « header » telle quelle ; seul l'affichage change.
 */
class EnteteDePage
{
    /**
     * @return array{titre: ?string, sousTitre: ?string, fil: list<array{0: string, 1: ?string}>, actions: list<string>}|null
     */
    public static function depuis(string $html): ?array
    {
        if (! str_contains($html, '<h1')) {
            return null;
        }

        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        $ok = $doc->loadHTML('<?xml encoding="UTF-8"><div id="racine">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        if (! $ok) {
            return null;
        }

        $x = new DOMXPath($doc);
        $h1 = $x->query('//h1')->item(0);
        if (! $h1) {
            return null;
        }

        // Fil d'Ariane (sans le libellé court réservé au téléphone)
        foreach (iterator_to_array($x->query('//nav[@aria-label="Breadcrumb"]//*[contains(concat(" ", normalize-space(@class), " "), " sm:hidden ")]')) as $court) {
            $court->parentNode->removeChild($court);
        }
        $fil = [];
        foreach ($x->query('//nav[@aria-label="Breadcrumb"]//li') as $li) {
            $lien = $x->query('.//a', $li)->item(0);
            if ($lien instanceof DOMElement) {
                $fil[] = [self::texte($lien), $lien->getAttribute('href') ?: null];
            } else {
                $texte = self::texte($li);
                if ($texte !== '') {
                    $fil[] = [$texte, null];
                }
            }
        }

        // Sous-titre : premier paragraphe qui suit le titre
        $sousTitre = null;
        for ($n = $h1->nextSibling; $n; $n = $n->nextSibling) {
            if ($n instanceof DOMElement && $n->tagName === 'p') {
                $sousTitre = self::texte($n) ?: null;
                break;
            }
        }

        // Boutons : liens, boutons et formulaires hors fil d'Ariane, sans compter ceux imbriqués
        $actions = [];
        foreach ($x->query('//a | //button | //form') as $el) {
            if ($x->query('ancestor::nav | ancestor::a | ancestor::button | ancestor::form', $el)->length) {
                continue;
            }
            $actions[] = $el;
        }

        // Bouton mis en avant : l'action de création ; à défaut, le seul bouton de la page
        $principal = null;
        foreach ($actions as $i => $el) {
            if (preg_match('/^(\+\s*)?(nouve|ajouter|créer|generer|générer|enregistrer|saisir)/iu', self::texte($el))) {
                $principal = $i;
                break;
            }
        }
        if ($principal === null && count($actions) === 1) {
            $principal = 0;
        }

        $html = [];
        foreach ($actions as $i => $el) {
            $html[] = self::bouton($doc, $x, $el, $i === $principal ? 'principal' : 'secondaire');
        }
        // Le bouton principal se place à droite, après les autres
        if ($principal !== null) {
            $p = $html[$principal];
            unset($html[$principal]);
            $html = [...array_values($html), $p];
        }

        // Le bouton « Retour » se place en premier et reste discret
        usort($html, fn ($a, $b) => (int) str_contains($b, 'data-retour') <=> (int) str_contains($a, 'data-retour'));

        return [
            'titre' => self::texte($h1) ?: null,
            'sousTitre' => $sousTitre,
            'fil' => $fil,
            'actions' => $html,
        ];
    }

    private static function bouton(DOMDocument $doc, DOMXPath $x, DOMElement $el, string $genre): string
    {
        // Retire les calques décoratifs et les effets d'apparition
        foreach (iterator_to_array($x->query('.//*[contains(concat(" ", normalize-space(@class), " "), " absolute ")]', $el)) as $deco) {
            $deco->parentNode->removeChild($deco);
        }
        foreach (iterator_to_array($x->query('.//svg', $el)) as $svg) {
            $svg->setAttribute('class', 'w-4 h-4 flex-shrink-0');
        }
        // Le texte court réservé au mobile fait doublon : on garde le libellé complet partout
        foreach (iterator_to_array($x->query('.//span', $el)) as $span) {
            $classe = ' ' . $span->getAttribute('class') . ' ';
            if (str_contains($classe, ' sm:hidden ') || str_contains($classe, ' md:hidden ')) {
                $span->parentNode->removeChild($span);
            } elseif (str_contains($classe, 'hidden')) {
                $span->setAttribute('class', '');
            }
        }

        $texte = mb_strtolower(self::texte($el));
        $retour = $texte === 'retour' || str_starts_with($texte, 'retour') || $texte === 'liste';
        if ($retour) {
            $genre = 'retour';
        }

        $classes = [
            'principal' => 'inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-blue-900 rounded-lg hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2',
            'secondaire' => 'inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600 dark:hover:bg-gray-700',
            'retour' => 'inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-gray-600 rounded-lg hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700',
        ][$genre];

        if ($el->tagName === 'form') {
            // Le formulaire garde son action ; on habille son bouton
            $el->setAttribute('class', 'inline');
            foreach ($x->query('.//button | .//input[@type="submit"]', $el) as $b) {
                $b->setAttribute('class', $classes);
            }
        } else {
            $el->setAttribute('class', $classes);
        }
        if ($retour) {
            $el->setAttribute('data-retour', '1');
        }

        return $doc->saveHTML($el);
    }

    private static function texte(\DOMNode $n): string
    {
        return trim(preg_replace('/\s+/u', ' ', $n->textContent));
    }
}
