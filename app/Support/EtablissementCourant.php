<?php

namespace App\Support;

use App\Models\Etablissement;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * L'établissement dont les données sont visibles pour la requête en cours.
 */
class EtablissementCourant
{
    /** Ne correspond à aucun établissement : rien n'est visible. */
    public const AUCUN = 0;

    private ?int $impose = null;

    private bool $lectureDuCompte = false;

    /** @var array<int, Etablissement> */
    private array $etablissements = [];

    /**
     * Établissement à filtrer, ou null s'il n'y a pas de filtre :
     * visiteur non connecté (page de connexion), ligne de commande, super administrateur.
     */
    public function filtre(): ?int
    {
        if ($this->impose !== null) {
            return $this->impose;
        }

        // Charger le compte connecté interroge « users », qui est lui-même filtré.
        if ($this->lectureDuCompte) {
            return null;
        }

        $this->lectureDuCompte = true;

        try {
            $user = Auth::user();

            if (!$user instanceof User) {
                return null;
            }

            $id = $user->getAttributes()['etablissement_id'] ?? null;

            if ($id !== null) {
                return (int) $id;
            }

            return $user->estSuperAdmin() ? null : self::AUCUN;
        } finally {
            $this->lectureDuCompte = false;
        }
    }

    /** Réglages de l'école en cours, relus une seule fois par requête. */
    public function etablissement(): Etablissement
    {
        $id = $this->pourCreation() ?? 0;

        return $this->etablissements[$id] ??= ($id ? Etablissement::find($id) : null) ?? new Etablissement();
    }

    public function oublier(): void
    {
        $this->etablissements = [];
    }

    /**
     * Établissement à donner à un nouvel enregistrement.
     */
    public function pourCreation(): ?int
    {
        $filtre = $this->filtre();

        if ($filtre !== null) {
            return $filtre ?: null;
        }

        // Hors connexion (commandes, imports initiaux) : sans ambiguïté s'il n'y a qu'une école.
        $ids = Etablissement::query()->limit(2)->pluck('id');

        return $ids->count() === 1 ? (int) $ids->first() : null;
    }

    /**
     * Exécute une action pour un établissement précis.
     */
    public function pour(Etablissement|int $etablissement, callable $action): mixed
    {
        $precedent = $this->impose;
        $this->impose = $etablissement instanceof Etablissement ? $etablissement->id : $etablissement;

        try {
            return $action();
        } finally {
            $this->impose = $precedent;
        }
    }
}
