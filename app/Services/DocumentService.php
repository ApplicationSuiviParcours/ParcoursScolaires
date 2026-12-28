<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Etablissement;
use App\Models\DocumentVersion;
use App\Models\User;
use App\Support\CourrierEnTete;
use App\Support\EtablissementCourant;
use App\Support\JetonOnlyOffice;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Bibliothèque de documents de l'école et échanges avec le serveur OnlyOffice.
 *
 * Les fichiers restent sur le disque privé. Le serveur OnlyOffice les lit par une adresse signée
 * et prévient GEST'PARC quand un document est enregistré ; chaque enregistrement garde l'ancienne version.
 */
class DocumentService
{
    public const DISQUE = 'local';

    /** Ce que l'on peut créer depuis GEST'PARC : modèle => [nom, extension]. */
    public const NOUVEAUX = [
        'courrier' => ['Courrier', 'docx'],
        'docx' => ['Document', 'docx'],
        'xlsx' => ['Classeur', 'xlsx'],
    ];

    /** Durée de validité de l'adresse de lecture donnée à OnlyOffice. */
    private const MINUTES_LECTURE = 240;

    public function disponible(): bool
    {
        return config('onlyoffice.url') !== '' && config('onlyoffice.secret') !== '';
    }

    /** Nouveau document : courrier à en-tête de l'école, document Word vide ou classeur Excel vide. */
    public function creerVide(string $titre, string $modele, User $auteur, ?int $dossierId = null): Document
    {
        $contenu = match ($modele) {
            'courrier' => CourrierEnTete::contenu(Etablissement::findOrFail($auteur->etablissement_id)),
            'docx' => $this->wordVide(),
            'xlsx' => $this->excelVide(),
        };

        return $this->creer($titre, self::NOUVEAUX[$modele][1], $contenu, $auteur, $dossierId);
    }

    public function envoyer(UploadedFile $fichier, ?string $titre, User $auteur, ?int $dossierId = null): Document
    {
        $extension = strtolower($fichier->getClientOriginalExtension());
        $titre = trim((string) $titre) ?: pathinfo($fichier->getClientOriginalName(), PATHINFO_FILENAME);

        return $this->creer(Str::limit($titre, 150, ''), $extension, (string) file_get_contents($fichier->getRealPath()), $auteur, $dossierId);
    }

    private function creer(string $titre, string $extension, string $contenu, User $auteur, ?int $dossierId = null): Document
    {
        $chemin = $this->nouveauChemin($auteur->etablissement_id, $extension);
        Storage::disk(self::DISQUE)->put($chemin, $contenu);

        return Document::create([
            'titre' => $titre,
            'dossier_id' => $dossierId,
            'extension' => $extension,
            'chemin' => $chemin,
            'taille' => strlen($contenu),
            'version' => 1,
            'cle' => $this->nouvelleCle(),
            'cree_par' => $auteur->id,
            'modifie_par' => $auteur->id,
        ]);
    }

    /** Remplace le contenu du document ; l'ancien fichier devient une version. */
    public function nouvelleVersion(Document $document, string $contenu, ?int $auteurId, bool $sessionTerminee = true): void
    {
        DB::transaction(function () use ($document, $contenu, $auteurId, $sessionTerminee) {
            $document = Document::query()->whereKey($document->id)->lockForUpdate()->firstOrFail();

            DocumentVersion::create([
                'document_id' => $document->id,
                'version' => $document->version,
                'chemin' => $document->chemin,
                'taille' => $document->taille,
                'modifie_par' => $document->modifie_par,
            ]);

            $chemin = $this->nouveauChemin($document->etablissement_id, $document->extension);
            Storage::disk(self::DISQUE)->put($chemin, $contenu);

            $document->forceFill([
                'chemin' => $chemin,
                'taille' => strlen($contenu),
                'version' => $document->version + 1,
                'modifie_par' => $auteurId,
                // Une nouvelle clé dit à OnlyOffice que le fichier a changé ; pas pendant un enregistrement forcé
                'cle' => $sessionTerminee ? $this->nouvelleCle() : $document->cle,
            ])->save();
        });
    }

    public function supprimer(Document $document): void
    {
        $chemins = $document->versions()->pluck('chemin')->push($document->chemin)->all();
        $document->delete();
        Storage::disk(self::DISQUE)->delete($chemins);
    }

    /**
     * Configuration de l'éditeur OnlyOffice pour ce document, signée avec le secret partagé.
     *
     * @return array<string, mixed>
     */
    public function configurationEditeur(Document $document, User $utilisateur): array
    {
        // Abonnement terminé : le document s'ouvre en lecture seule, comme le reste de l'application
        $modifiable = app(AbonnementService::class)->situation((int) $document->etablissement_id)['etat'] !== 'expire';

        $configuration = [
            'width' => '100%',
            'height' => '100%',
            'documentType' => $document->typeEditeur(),
            'document' => [
                'fileType' => $document->extension,
                'key' => $document->cle,
                'title' => $document->nomFichier(),
                'url' => $this->adresseApplication(URL::temporarySignedRoute('onlyoffice.fichier', now()->addMinutes(self::MINUTES_LECTURE), ['document' => $document->id], false)),
                'permissions' => ['edit' => $modifiable, 'download' => true, 'print' => true, 'comment' => $modifiable, 'review' => $modifiable],
            ],
            'editorConfig' => [
                'callbackUrl' => $this->adresseApplication(URL::signedRoute('onlyoffice.rappel', ['document' => $document->id], null, false)),
                'lang' => 'fr',
                'region' => 'fr-FR',
                'mode' => $modifiable ? 'edit' : 'view',
                'user' => ['id' => (string) $utilisateur->id, 'name' => $utilisateur->name],
                'customization' => [
                    'goback' => ['url' => route('documents.index'), 'text' => 'Retour aux documents'],
                    'compactHeader' => true,
                    'hideRightMenu' => false,
                ],
            ],
        ];

        $configuration['token'] = JetonOnlyOffice::signer($configuration, (string) config('onlyoffice.secret'));

        return $configuration;
    }

    /**
     * Avis envoyé par OnlyOffice pendant et après la modification d'un document.
     * Renvoie true si l'avis est traité (ou n'appelle rien), false s'il faut le refuser.
     */
    public function traiterRappel(Document $document, array $corps, ?string $entete): bool
    {
        $avis = $this->avisSigne($corps, $entete);

        if ($avis === null || ($avis['key'] ?? null) !== $document->cle) {
            return false;
        }

        $etat = (int) ($avis['status'] ?? 0);

        // 2 : document prêt à enregistrer (tout le monde a fermé) ; 6 : enregistrement forcé en cours de modification
        if (!in_array($etat, [2, 6], true)) {
            return true;
        }

        $contenu = $this->telecharger((string) ($avis['url'] ?? ''));

        if ($contenu === null) {
            return false;
        }

        $auteur = $this->auteurDeLAvis($document, $avis);
        $this->nouvelleVersion($document, $contenu, $auteur, $etat === 2);

        return true;
    }

    /** Contenu signé de l'avis : dans le corps (« token ») ou dans l'en-tête Authorization. */
    private function avisSigne(array $corps, ?string $entete): ?array
    {
        $secret = (string) config('onlyoffice.secret');

        if (isset($corps['token']) && is_string($corps['token'])) {
            return JetonOnlyOffice::lire($corps['token'], $secret);
        }

        if ($entete && str_starts_with($entete, 'Bearer ')) {
            $contenu = JetonOnlyOffice::lire(substr($entete, 7), $secret);

            return is_array($contenu['payload'] ?? null) ? $contenu['payload'] : null;
        }

        return null;
    }

    /** Fichier enregistré par OnlyOffice : seulement depuis le serveur OnlyOffice configuré. */
    private function telecharger(string $adresse): ?string
    {
        $hote = parse_url($adresse, PHP_URL_HOST);
        $publique = (string) config('onlyoffice.url');
        $interne = (string) config('onlyoffice.url_interne');
        $hotesPermis = array_filter([parse_url($publique, PHP_URL_HOST), parse_url($interne, PHP_URL_HOST)]);

        if (!$hote || !in_array($hote, $hotesPermis, true) || !in_array(parse_url($adresse, PHP_URL_SCHEME), ['http', 'https'], true)) {
            return null;
        }

        // Le serveur peut donner son adresse publique : GEST'PARC passe par l'adresse interne
        if ($interne !== '' && $publique !== '' && str_starts_with($adresse, $publique . '/')) {
            $adresse = $interne . substr($adresse, strlen($publique));
        }

        try {
            $reponse = Http::timeout(60)->withOptions(['allow_redirects' => false])->get($adresse);
        } catch (\Throwable) {
            return null;
        }

        $contenu = $reponse->successful() ? $reponse->body() : '';

        return $contenu !== '' && strlen($contenu) <= config('onlyoffice.taille_max') * 1024 * 4 ? $contenu : null;
    }

    /** Compte de l'école qui a fait la dernière modification, d'après l'avis. */
    private function auteurDeLAvis(Document $document, array $avis): ?int
    {
        $id = (int) (collect($avis['users'] ?? [])->last() ?? 0);

        return $id && User::withoutGlobalScopes()->whereKey($id)->where('etablissement_id', $document->etablissement_id)->exists() ? $id : null;
    }

    private function adresseApplication(string $chemin): string
    {
        $base = (string) config('onlyoffice.url_application') ?: rtrim(request()->root() ?: (string) config('app.url'), '/');

        return $base . $chemin;
    }

    private function nouveauChemin(?int $etablissementId, string $extension): string
    {
        $ecole = $etablissementId ?? app(EtablissementCourant::class)->pourCreation();

        return "documents/$ecole/" . Str::uuid() . ".$extension";
    }

    private function nouvelleCle(): string
    {
        return Str::random(40);
    }

    /** Document Word vide (une page, police par défaut). */
    private function wordVide(): string
    {
        $zip = new \ZipArchive();
        $fichier = tempnam(sys_get_temp_dir(), 'docx');
        $zip->open($fichier, \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/><Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        // Arial 11, français (correcteur), interligne 1,15 et 8 pt après chaque paragraphe
        $zip->addFromString('word/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="Arial" w:hAnsi="Arial" w:eastAsia="Arial" w:cs="Arial"/><w:sz w:val="22"/><w:szCs w:val="22"/><w:lang w:val="fr-FR" w:eastAsia="fr-FR" w:bidi="ar-SA"/></w:rPr></w:rPrDefault><w:pPrDefault><w:pPr><w:spacing w:after="160" w:line="276" w:lineRule="auto"/></w:pPr></w:pPrDefault></w:docDefaults><w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/><w:qFormat/></w:style><w:style w:type="paragraph" w:styleId="Titre1"><w:name w:val="heading 1"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:qFormat/><w:pPr><w:keepNext/><w:spacing w:before="240" w:after="120"/><w:outlineLvl w:val="0"/></w:pPr><w:rPr><w:b/><w:sz w:val="32"/><w:szCs w:val="32"/></w:rPr></w:style><w:style w:type="paragraph" w:styleId="Titre2"><w:name w:val="heading 2"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:qFormat/><w:pPr><w:keepNext/><w:spacing w:before="200" w:after="80"/><w:outlineLvl w:val="1"/></w:pPr><w:rPr><w:b/><w:sz w:val="26"/><w:szCs w:val="26"/></w:rPr></w:style></w:styles>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p/><w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1417" w:right="1417" w:bottom="1417" w:left="1417" w:header="708" w:footer="708" w:gutter="0"/></w:sectPr></w:body></w:document>');
        $zip->close();
        $contenu = (string) file_get_contents($fichier);
        @unlink($fichier);

        return $contenu;
    }

    private function excelVide(): string
    {
        $classeur = new Spreadsheet();
        $classeur->getDefaultStyle()->getFont()->setName('Arial')->setSize(11);
        $classeur->getActiveSheet()->setTitle('Feuille 1');
        ob_start();
        (new Xlsx($classeur))->save('php://output');

        return (string) ob_get_clean();
    }
}
