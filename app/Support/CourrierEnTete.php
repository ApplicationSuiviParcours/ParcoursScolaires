<?php

namespace App\Support;

use App\Models\Etablissement;
use Illuminate\Support\Facades\Storage;

/**
 * Courrier Word prêt à écrire : en-tête officiel de l'école (comme les bulletins), lieu et date,
 * objet, formules et bloc du responsable ; coordonnées en pied de page.
 *
 * La signature et le cachet ne sont pas repris : dans un fichier modifiable,
 * ils pourraient être copiés pour fabriquer de faux documents.
 */
final class CourrierEnTete
{
    /** Largeur utile d'une page A4 avec 2,5 cm de marges, en vingtièmes de point. */
    private const LARGEUR = 9072;

    private const EMU_PAR_CM = 360000;

    public static function contenu(Etablissement $ecole): string
    {
        $logo = self::logo($ecole);
        $fichier = tempnam(sys_get_temp_dir(), 'courrier');
        $zip = new \ZipArchive();
        $zip->open($fichier, \ZipArchive::OVERWRITE);

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Default Extension="png" ContentType="image/png"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            . '<Override PartName="/word/header1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.header+xml"/>'
            . '<Override PartName="/word/footer1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.footer+xml"/>'
            . '</Types>');
        $zip->addFromString('_rels/.rels', self::relations(['officeDocument' => 'word/document.xml']));
        $zip->addFromString('word/_rels/document.xml.rels', self::relations(['styles' => 'styles.xml', 'header' => 'header1.xml', 'footer' => 'footer1.xml']));
        $zip->addFromString('word/styles.xml', self::styles());
        $zip->addFromString('word/header1.xml', self::entete($ecole, $logo));
        $zip->addFromString('word/footer1.xml', self::pied($ecole));
        $zip->addFromString('word/document.xml', self::corps($ecole));

        if ($logo) {
            $zip->addFromString('word/_rels/header1.xml.rels', self::relations(['image' => 'media/logo.png']));
            $zip->addFromString('word/media/logo.png', $logo['png']);
        }

        $zip->close();
        $contenu = (string) file_get_contents($fichier);
        @unlink($fichier);

        return $contenu;
    }

    /** @return array{png: string, l: int, h: int}|null  taille en EMU, au plus 2 cm de haut et 3,5 cm de large */
    private static function logo(Etablissement $ecole): ?array
    {
        if (!$ecole->logo || !Storage::disk(ImageDocument::DISQUE)->exists($ecole->logo)) {
            return null;
        }

        $image = @imagecreatefromstring((string) Storage::disk(ImageDocument::DISQUE)->get($ecole->logo));

        if ($image === false) {
            return null;
        }

        imagesavealpha($image, true);
        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();

        $echelle = min(2 * self::EMU_PAR_CM / imagesy($image), 3.5 * self::EMU_PAR_CM / imagesx($image));

        return ['png' => $png, 'l' => (int) round(imagesx($image) * $echelle), 'h' => (int) round(imagesy($image) * $echelle)];
    }

    private static function entete(Etablissement $ecole, ?array $logo): string
    {
        $couleur = ltrim(strtoupper($ecole->couleurPrincipale()), '#');
        $tutelle = array_filter(array_map('trim', explode("\n", (string) $ecole->tutelle)));
        $gauche = array_merge($ecole->pays ? [self::texte($ecole->pays, ['gras' => true, 'taille' => 17])] : [], array_map(fn ($l) => self::texte($l, ['taille' => 17]), $tutelle));
        $milieu = $logo ? [self::image($logo)] : ($ecole->sigle ? [self::texte($ecole->sigle, ['gras' => true, 'taille' => 28, 'couleur' => $couleur])] : []);
        $droite = array_merge(
            [self::texte(mb_strtoupper($ecole->nom), ['gras' => true, 'taille' => 24, 'couleur' => $couleur])],
            $ecole->devise ? [self::texte($ecole->devise, ['italique' => true, 'taille' => 17])] : [],
            array_map(fn ($l) => self::texte($l, ['taille' => 17, 'couleur' => '374151']), self::coordonnees($ecole)),
        );

        $colonne = fn (array $lignes, int $largeur, string $alignement) => '<w:tc><w:tcPr><w:tcW w:w="' . $largeur . '" w:type="dxa"/><w:vAlign w:val="' . ($alignement === 'center' ? 'center' : 'top') . '"/></w:tcPr>'
            . (implode('', array_map(fn ($l) => '<w:p><w:pPr><w:spacing w:after="0" w:line="240" w:lineRule="auto"/><w:jc w:val="' . $alignement . '"/></w:pPr>' . $l . '</w:p>', $lignes)) ?: '<w:p/>')
            . '</w:tc>';

        [$l1, $l2, $l3] = [(int) (self::LARGEUR * 0.34), (int) (self::LARGEUR * 0.22), self::LARGEUR - (int) (self::LARGEUR * 0.34) - (int) (self::LARGEUR * 0.22)];

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:hdr ' . self::ESPACES . '>'
            . '<w:tbl><w:tblPr><w:tblW w:w="' . self::LARGEUR . '" w:type="dxa"/><w:tblBorders><w:top w:val="nil"/><w:left w:val="nil"/><w:bottom w:val="nil"/><w:right w:val="nil"/><w:insideH w:val="nil"/><w:insideV w:val="nil"/></w:tblBorders><w:tblLayout w:type="fixed"/><w:tblCellMar><w:left w:w="0" w:type="dxa"/><w:right w:w="0" w:type="dxa"/></w:tblCellMar></w:tblPr>'
            . '<w:tblGrid><w:gridCol w:w="' . $l1 . '"/><w:gridCol w:w="' . $l2 . '"/><w:gridCol w:w="' . $l3 . '"/></w:tblGrid>'
            . '<w:tr>' . $colonne($gauche, $l1, 'left') . $colonne($milieu, $l2, 'center') . $colonne($droite, $l3, 'right') . '</w:tr></w:tbl>'
            . '<w:p><w:pPr><w:pBdr><w:bottom w:val="single" w:sz="12" w:space="1" w:color="' . $couleur . '"/></w:pBdr><w:spacing w:after="0"/></w:pPr></w:p>'
            . '</w:hdr>';
    }

    private static function pied(Etablissement $ecole): string
    {
        $ligne = implode(' · ', array_filter([$ecole->nom, implode(', ', array_filter([$ecole->adresse, $ecole->ville])), $ecole->telephone ? "Tél : $ecole->telephone" : null, $ecole->email]));

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:ftr ' . self::ESPACES . '>'
            . '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="0"/></w:pPr>' . self::texte($ligne, ['taille' => 15, 'couleur' => '6B7280']) . '</w:p>'
            . '</w:ftr>';
    }

    private static function corps(Etablissement $ecole): string
    {
        $date = now()->locale('fr')->isoFormat('D MMMM YYYY');
        $lieuDate = ($ecole->ville ? $ecole->ville . ', le ' : 'Le ') . $date;
        $paragraphe = fn (string $contenu, array $options = []) => '<w:p><w:pPr>'
            . (isset($options['jc']) ? '<w:jc w:val="' . $options['jc'] . '"/>' : '')
            . (isset($options['avant']) ? '<w:spacing w:before="' . $options['avant'] . '"/>' : '')
            . '</w:pPr>' . $contenu . '</w:p>';

        $corps = $paragraphe(self::texte($lieuDate), ['jc' => 'right', 'avant' => 240])
            . $paragraphe(self::texte('Objet : ', ['gras' => true]) . self::texte('…'), ['avant' => 480])
            . $paragraphe(self::texte('Madame, Monsieur,'), ['avant' => 360])
            . $paragraphe(self::texte('Votre texte ici.'))
            . $paragraphe(self::texte('Veuillez agréer, Madame, Monsieur, l\'expression de nos salutations distinguées.'), ['avant' => 240])
            . $paragraphe(self::texte($ecole->responsable_libelle, ['gras' => true]), ['jc' => 'right', 'avant' => 480])
            . ($ecole->responsable_nom ? $paragraphe(self::texte($ecole->responsable_nom), ['jc' => 'right']) : '');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document ' . self::ESPACES . '><w:body>' . $corps
            . '<w:sectPr><w:headerReference w:type="default" r:id="rId2"/><w:footerReference w:type="default" r:id="rId3"/>'
            . '<w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1984" w:right="1417" w:bottom="1417" w:left="1417" w:header="567" w:footer="567" w:gutter="0"/></w:sectPr>'
            . '</w:body></w:document>';
    }

    /** @return list<string> */
    private static function coordonnees(Etablissement $ecole): array
    {
        return array_values(array_filter([
            implode(', ', array_filter([$ecole->adresse, $ecole->ville])),
            $ecole->telephone ? "Tél : $ecole->telephone" : null,
            $ecole->boite_postale ? "B.P. : $ecole->boite_postale" : null,
            $ecole->email,
            $ecole->site_web,
        ]));
    }

    /** Morceau de texte (w:r), échappé. Taille en demi-points. */
    private static function texte(string $texte, array $options = []): string
    {
        $proprietes = ($options['gras'] ?? false ? '<w:b/>' : '')
            . ($options['italique'] ?? false ? '<w:i/>' : '')
            . (isset($options['couleur']) ? '<w:color w:val="' . $options['couleur'] . '"/>' : '')
            . (isset($options['taille']) ? '<w:sz w:val="' . $options['taille'] . '"/><w:szCs w:val="' . $options['taille'] . '"/>' : '');

        return '<w:r>' . ($proprietes ? "<w:rPr>$proprietes</w:rPr>" : '') . '<w:t xml:space="preserve">' . htmlspecialchars($texte, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</w:t></w:r>';
    }

    private static function image(array $logo): string
    {
        return '<w:r><w:drawing><wp:inline distT="0" distB="0" distL="0" distR="0">'
            . '<wp:extent cx="' . $logo['l'] . '" cy="' . $logo['h'] . '"/><wp:docPr id="1" name="Logo"/>'
            . '<a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            . '<pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture"><pic:nvPicPr><pic:cNvPr id="1" name="logo.png"/><pic:cNvPicPr/></pic:nvPicPr>'
            . '<pic:blipFill><a:blip r:embed="rId1"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
            . '<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $logo['l'] . '" cy="' . $logo['h'] . '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr>'
            . '</pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r>';
    }

    /** Relations d'une partie : type => cible ; identifiants rId1, rId2… dans l'ordre. */
    private static function relations(array $cibles): string
    {
        $base = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/';
        $n = 0;

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . implode('', array_map(function ($type, $cible) use ($base, &$n) {
                $n++;

                return '<Relationship Id="rId' . $n . '" Type="' . $base . $type . '" Target="' . $cible . '"/>';
            }, array_keys($cibles), $cibles))
            . '</Relationships>';
    }

    private static function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="Arial" w:hAnsi="Arial" w:eastAsia="Arial" w:cs="Arial"/><w:sz w:val="22"/><w:szCs w:val="22"/><w:lang w:val="fr-FR" w:eastAsia="fr-FR" w:bidi="ar-SA"/></w:rPr></w:rPrDefault>'
            . '<w:pPrDefault><w:pPr><w:spacing w:after="160" w:line="276" w:lineRule="auto"/></w:pPr></w:pPrDefault></w:docDefaults>'
            . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/><w:qFormat/></w:style>'
            . '</w:styles>';
    }

    private const ESPACES = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" '
        . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" '
        . 'xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing"';
}
