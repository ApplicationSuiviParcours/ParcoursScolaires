<?php

namespace App\Services;

use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Inscription;
use App\Support\EtablissementCourant;
use App\Support\ImageDocument;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Cartes scolaires recto-verso, avec un QR code qui renvoie vers une page de vérification.
 *
 * Le QR code contient l'élève, l'année et une empreinte calculée avec la clé de l'application :
 * une carte ne peut donc pas être fabriquée pour un autre élève ou une autre année.
 */
class CarteScolaireService
{
    /** Cartes par planche A4 : 2 colonnes, 5 rangées. */
    public const PAR_PAGE = 10;

    public function empreinte(int $eleveId, int $anneeId): string
    {
        return substr(hash_hmac('sha256', "carte|$eleveId|$anneeId", (string) config('app.key')), 0, 16);
    }

    public function adresseVerification(Eleve $eleve, AnneeScolaire $annee): string
    {
        return route('carte.verifier', ['eleve' => $eleve->id, 'annee' => $annee->id, 'empreinte' => $this->empreinte($eleve->id, $annee->id)]);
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
     * PDF à imprimer en recto-verso (retournement sur le bord long) :
     * une planche de rectos, puis la planche des versos correspondants, colonnes inversées.
     *
     * @param  Collection<int, Eleve>  $eleves
     */
    public function pdf(Collection $eleves, AnneeScolaire $annee, ?Classe $classe = null): \Barryvdh\DomPDF\PDF
    {
        $ecole = Etablissement::duDocument($eleves->first());

        $cartes = $eleves->map(function (Eleve $eleve) use ($annee, $classe) {
            $nomClasse = $classe?->nom ?? $this->inscription($eleve, $annee)?->classe?->nom;

            return [
                'nom' => Str::upper($eleve->nom),
                'prenom' => $eleve->prenom,
                'matricule' => $eleve->matricule,
                'classe' => $nomClasse,
                'naissance' => $eleve->date_naissance ? \Illuminate\Support\Carbon::parse($eleve->date_naissance)->format('d/m/Y') : null,
                'photo' => ImageDocument::enLigne($eleve->photo, 'public'),
                'initiales' => Str::upper(mb_substr((string) $eleve->prenom, 0, 1) . mb_substr((string) $eleve->nom, 0, 1)),
                'qr' => $this->qr($this->adresseVerification($eleve, $annee)),
            ];
        })->values();

        return Pdf::loadView('cartes.planches', [
            'pages' => $cartes->chunk(self::PAR_PAGE)->map->values(),
            'ecole' => $ecole,
            'annee' => $annee,
            'couleur' => $ecole->couleurPrincipale(),
            'logo' => $ecole->image('logo'),
            'cachet' => $ecole->image('cachet'),
            'signature' => $ecole->image('signature'),
        ])->setPaper('A4');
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
    public function verifier(int $eleveId, int $anneeId, string $empreinte): array
    {
        if (!hash_equals($this->empreinte($eleveId, $anneeId), $empreinte)) {
            return ['etat' => 'invalide'];
        }

        $eleve = Eleve::withoutGlobalScopes()->find($eleveId);

        if (!$eleve) {
            return ['etat' => 'invalide'];
        }

        return app(EtablissementCourant::class)->pour((int) $eleve->etablissement_id, function () use ($eleve, $anneeId) {
            $annee = AnneeScolaire::query()->find($anneeId);
            $inscription = $annee ? $this->inscription($eleve, $annee) : null;

            if (!$annee || !$inscription || !$eleve->statut) {
                return ['etat' => 'invalide'];
            }

            $enCours = $this->anneeEnCours();

            return [
                'etat' => $enCours && $enCours->id === $annee->id ? 'valable' : 'expiree',
                'eleve' => $eleve,
                'classe' => $inscription->classe?->nom,
                'annee' => $annee,
                'ecole' => Etablissement::find($eleve->etablissement_id),
            ];
        });
    }

    public function nomFichier(string $sujet, AnneeScolaire $annee): string
    {
        return 'cartes_scolaires_' . Str::slug($sujet) . '_' . Str::slug($annee->nom) . '.pdf';
    }
}
