<?php

namespace App\Services;

use App\Models\AnneeScolaire;
use App\Models\CartePerdue;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\User;
use App\Models\Etablissement;
use App\Models\Inscription;
use App\Support\EtablissementCourant;
use App\Support\FondCarte;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Cartes scolaires recto-verso, avec un QR code qui renvoie vers une page de vérification.
 *
 * Le QR code contient l'élève, l'année et une empreinte calculée avec la clé de l'application :
 * une carte ne peut donc pas être fabriquée pour un autre élève ou une autre année.
 */
class CarteScolaireService
{
    /** Cartes par planche A4 : 2 colonnes × 4 rangées (horizontal), 3 × 3 (vertical), marges de coupe comprises. */
    public const PAR_PAGE = 8;
    public const PAR_PAGE_VERTICAL = 9;

    /** Formats d'impression : feuille A4 à découper, ou une carte par page pour une imprimante de cartes. */
    public const FORMATS = ['a4' => 'Feuille A4 à découper', 'imprimante' => 'Imprimante de cartes'];

    private const POINTS_PAR_MM = 72 / 25.4;

    /** Côté de la photo ronde, en pixels. */
    private const PHOTO_PX = 360;

    /** Empreinte du QR code. La première carte de l'année n'a pas de numéro dans son calcul. */
    public function empreinte(int $eleveId, int $anneeId, int $numero = 1): string
    {
        $sujet = $numero > 1 ? "carte|$eleveId|$anneeId|$numero" : "carte|$eleveId|$anneeId";

        return substr(hash_hmac('sha256', $sujet, (string) config('app.key')), 0, 16);
    }

    public function adresseVerification(Eleve $eleve, AnneeScolaire $annee, ?int $numero = null): string
    {
        $numero ??= $this->numero($eleve, $annee);

        return route('carte.verifier', array_filter([
            'eleve' => $eleve->id,
            'annee' => $annee->id,
            'empreinte' => $this->empreinte($eleve->id, $annee->id, $numero),
            'numero' => $numero > 1 ? $numero : null,
        ]));
    }

    /** Numéro de la carte en cours : 1, puis un de plus à chaque carte déclarée perdue. */
    public function numero(Eleve $eleve, AnneeScolaire $annee): int
    {
        return 1 + (int) CartePerdue::query()->where('eleve_id', $eleve->id)->where('annee_scolaire_id', $annee->id)->max('numero');
    }

    /**
     * Déclare perdue la carte en cours : elle n'est plus valable au scan.
     * Renvoie le numéro de la nouvelle carte à imprimer.
     */
    public function declarerPerdue(Eleve $eleve, AnneeScolaire $annee): int
    {
        return DB::transaction(function () use ($eleve, $annee) {
            Eleve::query()->whereKey($eleve->id)->lockForUpdate()->first();
            $numero = $this->numero($eleve, $annee);

            $perdue = CartePerdue::create([
                'eleve_id' => $eleve->id,
                'annee_scolaire_id' => $annee->id,
                'numero' => $numero,
                'declaree_par' => Auth::id(),
            ]);

            app(Journal::class)->ecrire('carte_perdue', $perdue, "Carte n° $numero de {$eleve->prenom} " . Str::upper($eleve->nom) . " ({$annee->nom}) déclarée perdue");

            return $numero + 1;
        });
    }

    /** Année des cartes : l'année active de l'école, sinon la plus récente. */
    public function anneeEnCours(): ?AnneeScolaire
    {
        return AnneeScolaire::query()->where('active', true)->first() ?? AnneeScolaire::query()->orderByDesc('date_debut')->first();
    }

    /** Inscription de l'élève pour l'année, avec sa classe. */
    public function inscription(Eleve $eleve, AnneeScolaire $annee): ?Inscription
    {
        return Inscription::query()->actives()->where('eleve_id', $eleve->id)->where('annee_scolaire_id', $annee->id)->with('classe')->first();
    }

    /** Élèves inscrits dans la classe, par ordre alphabétique. */
    public function elevesDeLaClasse(Classe $classe): Collection
    {
        return Eleve::query()
            ->whereIn('id', Inscription::query()->actives()->where('classe_id', $classe->id)->where('annee_scolaire_id', $classe->annee_scolaire_id)->select('eleve_id'))
            ->orderBy('nom')->orderBy('prenom')->get();
    }

    /**
     * PDF des cartes. Format « a4 » : à imprimer en recto-verso (retournement sur le bord long),
     * une planche de rectos puis la planche des versos, colonnes inversées.
     * Format « imprimante » : une page par face, au format exact de la carte.
     *
     * @param  Collection<int, Eleve>  $eleves
     */
    public function pdf(Collection $eleves, AnneeScolaire $annee, ?Classe $classe = null, string $format = 'a4'): \Barryvdh\DomPDF\PDF
    {
        $ecole = Etablissement::duDocument($eleves->first());
        $perdues = CartePerdue::query()->where('annee_scolaire_id', $annee->id)->whereIn('eleve_id', $eleves->pluck('id'))
            ->groupBy('eleve_id')->selectRaw('eleve_id, max(numero) as dernier')->pluck('dernier', 'eleve_id');

        $cartes = $eleves->map(function (Eleve $eleve) use ($annee, $classe, $perdues) {
            $nomClasse = $classe?->nom ?? $this->inscription($eleve, $annee)?->classe?->nom;
            $numero = 1 + (int) ($perdues[$eleve->id] ?? 0);

            return [
                'nom' => Str::upper($eleve->nom),
                'prenom' => $eleve->prenom,
                'matricule' => $eleve->matricule,
                'classe' => $nomClasse,
                'naissance' => $eleve->date_naissance ? \Illuminate\Support\Carbon::parse($eleve->date_naissance)->format('d/m/Y') : null,
                'photo_ronde' => $this->photoRonde($eleve->photo),
                'initiales' => Str::upper(mb_substr((string) $eleve->prenom, 0, 1) . mb_substr((string) $eleve->nom, 0, 1)),
                'numero' => $numero,
                'qr' => $this->qr($this->adresseVerification($eleve, $annee, $numero)),
            ];
        })->values();

        $modele = $ecole->carteModele();
        $gabarit = $this->donneesGabarit($ecole, $annee, $modele, ...$ecole->carteCouleurs());

        if ($format === 'imprimante') {
            [$l, $h] = FondCarte::vertical($modele) ? [54, 85.6] : [85.6, 54];

            return Pdf::loadView('cartes.unite', $gabarit + ['cartes' => $cartes])
                ->setPaper([0, 0, $l * self::POINTS_PAR_MM, $h * self::POINTS_PAR_MM]);
        }

        return Pdf::loadView('cartes.planches', $gabarit + [
            'pages' => $cartes->chunk(FondCarte::vertical($modele) ? self::PAR_PAGE_VERTICAL : self::PAR_PAGE)->map->values(),
        ])->setPaper('A4');
    }

    /**
     * Ce dont les gabarits de carte ont besoin, hors données de l'élève.
     *
     * @return array<string, mixed>
     */
    public function donneesGabarit(Etablissement $ecole, AnneeScolaire $annee, string $modele, string $c1, string $c2, bool $garderFonds = true): array
    {
        return [
            'ecole' => $ecole,
            'annee' => $annee,
            'modele' => $modele,
            'c1' => $c1,
            'c2' => $c2,
            'fonce' => FondCarte::melange($c1, '#000000', 0.38),
            'fonds' => [
                'recto' => FondCarte::enLigne($modele, 'recto', $c1, $c2, $garderFonds),
                'verso' => FondCarte::enLigne($modele, 'verso', $c1, $c2, $garderFonds),
            ],
            'logo' => $ecole->image('logo'),
            'cachet' => $ecole->image('cachet'),
            'signature' => $ecole->image('signature'),
            'lieu' => collect([$ecole->boite_postale ? 'BP ' . $ecole->boite_postale : null, $ecole->ville, $ecole->pays])->filter()->implode(', '),
        ];
    }

    /**
     * Photo découpée en cercle, sur fond transparent : le générateur de PDF
     * ne sait pas arrondir une image. Dessinée deux fois plus grande puis réduite pour lisser le bord.
     */
    public function photoRonde(?string $chemin): ?string
    {
        if (!$chemin || !Storage::disk('public')->exists($chemin)) {
            return null;
        }

        $source = @imagecreatefromstring((string) Storage::disk('public')->get($chemin));

        if ($source === false) {
            return null;
        }

        $grand = self::PHOTO_PX * 2;
        $cote = min(imagesx($source), imagesy($source));
        $photo = imagecreatetruecolor($grand, $grand);
        imagecopyresampled($photo, $source, 0, 0, intdiv(imagesx($source) - $cote, 2), intdiv(imagesy($source) - $cote, 2), $grand, $grand, $cote, $cote);

        // Tout ce qui est hors du cercle prend une couleur repère, rendue transparente à la copie.
        $masque = imagecreatetruecolor($grand, $grand);
        $repere = imagecolorallocate($masque, 255, 0, 254);
        $trou = imagecolorallocate($masque, 0, 255, 1);
        imagefill($masque, 0, 0, $repere);
        imagefilledellipse($masque, intdiv($grand, 2), intdiv($grand, 2), $grand, $grand, $trou);
        imagecolortransparent($masque, $trou);
        imagecopy($photo, $masque, 0, 0, 0, 0, $grand, $grand);
        imagecolortransparent($photo, imagecolorallocate($photo, 255, 0, 254));

        $detoure = imagecreatetruecolor($grand, $grand);
        imagealphablending($detoure, false);
        imagesavealpha($detoure, true);
        imagefill($detoure, 0, 0, imagecolorallocatealpha($detoure, 255, 255, 255, 127));
        imagecopy($detoure, $photo, 0, 0, 0, 0, $grand, $grand);

        $rond = imagecreatetruecolor(self::PHOTO_PX, self::PHOTO_PX);
        imagealphablending($rond, false);
        imagesavealpha($rond, true);
        imagefill($rond, 0, 0, imagecolorallocatealpha($rond, 255, 255, 255, 127));
        imagecopyresampled($rond, $detoure, 0, 0, 0, 0, self::PHOTO_PX, self::PHOTO_PX, $grand, $grand);

        ob_start();
        imagepng($rond);

        return 'data:image/png;base64,' . base64_encode((string) ob_get_clean());
    }

    /** QR code en image PNG intégrée. */
    public function qr(string $contenu): string
    {
        return (new QRCode(new QROptions([
            'outputType' => QROutputInterface::GDIMAGE_PNG,
            'eccLevel' => EccLevel::M,
            'scale' => 6,
            'quietzoneSize' => 1,
            'outputBase64' => true,
        ])))->render($contenu);
    }

    /**
     * Résultat de la vérification d'une carte scannée (page publique).
     *
     * @return array{etat: string, eleve?: Eleve, classe?: ?string, annee?: AnneeScolaire, ecole?: Etablissement}
     */
    public function verifier(int $eleveId, int $anneeId, string $empreinte, int $numero = 1): array
    {
        if ($numero < 1 || !hash_equals($this->empreinte($eleveId, $anneeId, $numero), $empreinte)) {
            return ['etat' => 'invalide'];
        }

        $eleve = Eleve::withoutGlobalScopes()->find($eleveId);

        if (!$eleve) {
            return ['etat' => 'invalide'];
        }

        return app(EtablissementCourant::class)->pour((int) $eleve->etablissement_id, function () use ($eleve, $anneeId, $numero) {
            $annee = AnneeScolaire::query()->find($anneeId);
            $inscription = $annee ? $this->inscription($eleve, $annee) : null;

            if (!$annee || !$inscription || !$eleve->statut) {
                return ['etat' => 'invalide'];
            }

            $enCours = $this->anneeEnCours();
            $etat = match (true) {
                $numero < $this->numero($eleve, $annee) => 'perdue',
                $enCours && $enCours->id === $annee->id => 'valable',
                default => 'expiree',
            };

            return [
                'etat' => $etat,
                'eleve' => $eleve,
                'classe' => $inscription->classe?->nom,
                'annee' => $annee,
                'ecole' => Etablissement::find($eleve->etablissement_id),
            ];
        });
    }

    /**
     * Connexion à l'application mobile avec la carte : le lien lu dans le QR code désigne l'élève.
     * Seule une carte valable (année en cours, non déclarée perdue) d'un élève qui a un compte est acceptée.
     * Le mot de passe reste toujours demandé : la carte n'est qu'un identifiant.
     *
     * @return array{etat: string, message?: string, user?: User, eleve?: Eleve, classe?: ?string, ecole?: ?Etablissement}
     */
    public function compteDepuisLien(string $lien): array
    {
        if (!preg_match('#/carte/(\d+)/(\d+)/([0-9a-f]{16})(?:/(\d+))?/?(?:[?\#].*)?$#', trim($lien), $m)) {
            return ['etat' => 'invalide', 'message' => "Ce QR code n'est pas celui d'une carte scolaire GEST'PARC."];
        }

        $resultat = $this->verifier((int) $m[1], (int) $m[2], $m[3], isset($m[4]) && $m[4] !== '' ? (int) $m[4] : 1);

        $message = match ($resultat['etat']) {
            'valable' => null,
            'perdue' => "Cette carte a été déclarée perdue ou remplacée : elle ne permet plus de se connecter. Utilisez la nouvelle carte ou votre matricule.",
            'expiree' => "Cette carte concerne une année scolaire passée. Utilisez la carte de cette année ou votre matricule.",
            default => "Cette carte n'est pas reconnue. Connectez-vous avec votre matricule.",
        };

        if ($message) {
            return ['etat' => $resultat['etat'], 'message' => $message];
        }

        $user = $resultat['eleve']->user_id ? User::withoutGlobalScopes()->find($resultat['eleve']->user_id) : null;

        if (!$user) {
            return ['etat' => 'sans_compte', 'message' => "Cet élève n'a pas encore de compte pour l'application. Demandez-le à l'école."];
        }

        return $resultat + ['user' => $user];
    }

    public function nomFichier(string $sujet, AnneeScolaire $annee): string
    {
        return 'cartes_scolaires_' . Str::slug($sujet) . '_' . Str::slug($annee->nom) . '.pdf';
    }
}
