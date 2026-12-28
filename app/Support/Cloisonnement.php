<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * À quel établissement appartient chaque table. C'est la seule description du cloisonnement :
 * les modèles (AppartientAEtablissement) et la validation (PresenceParEtablissement) s'en servent.
 */
class Cloisonnement
{
    /** Tables qui portent la colonne etablissement_id. */
    public const DIRECTES = [
        'users', 'annee_scolaires', 'appels', 'classes', 'matieres', 'eleves', 'enseignants', 'parent_eleves',
        'types_frais', 'grilles_tarifaires', 'paiements', 'cours', 'abonnements', 'journal_actions', 'documents', 'document_dossiers',
    ];

    /** Tables rattachées par une autre : table => [colonne, table directe]. */
    public const INDIRECTES = [
        'absences' => ['eleve_id', 'eleves'],
        'bulletins' => ['eleve_id', 'eleves'],
        'cartes_perdues' => ['eleve_id', 'eleves'],
        'chapitres' => ['matiere_id', 'matieres'],
        'classe_matieres' => ['classe_id', 'classes'],
        'cours_classe' => ['classe_id', 'classes'],
        'cours_consultations' => ['cours_id', 'cours'],
        'document_versions' => ['document_id', 'documents'],
        'echeances' => ['grille_tarifaire_id', 'grilles_tarifaires'],
        'eleve_parents' => ['eleve_id', 'eleves'],
        'emploi_du_temps' => ['classe_id', 'classes'],
        'enseignant_matiere_classe' => ['classe_id', 'classes'],
        'evaluations' => ['classe_id', 'classes'],
        'frais_eleves' => ['eleve_id', 'eleves'],
        'inscriptions' => ['eleve_id', 'eleves'],
        'notes' => ['eleve_id', 'eleves'],
        'notifications' => ['user_id', 'users'],
        'paiement_affectations' => ['paiement_id', 'paiements'],
        'parcours_anterieurs' => ['eleve_id', 'eleves'],
        'reinscriptions' => ['eleve_id', 'eleves'],
    ];

    /** Références à vérifier avant d'enregistrer : colonne => table. */
    public const REFERENCES = [
        'annee_scolaire_id' => 'annee_scolaires',
        'bulletin_id' => 'bulletins',
        'chapitre_id' => 'chapitres',
        'classe_id' => 'classes',
        'cours_id' => 'cours',
        'document_id' => 'documents',
        'dossier_id' => 'document_dossiers',
        'echeance_id' => 'echeances',
        'eleve_id' => 'eleves',
        'enseignant_id' => 'enseignants',
        'evaluation_id' => 'evaluations',
        'frais_eleve_id' => 'frais_eleves',
        'grille_tarifaire_id' => 'grilles_tarifaires',
        'matiere_id' => 'matieres',
        'paiement_id' => 'paiements',
        'parent_eleve_id' => 'parent_eleves',
        'type_frais_id' => 'types_frais',
        'user_id' => 'users',
    ];

    public static function concerne(string $table): bool
    {
        return in_array($table, self::DIRECTES, true) || isset(self::INDIRECTES[$table]);
    }

    /**
     * Limite une requête (Eloquent ou simple) aux lignes d'un établissement.
     */
    public static function appliquer($query, string $table, int $etablissementId): void
    {
        if (in_array($table, self::DIRECTES, true)) {
            $query->where("$table.etablissement_id", $etablissementId);

            return;
        }

        [$colonne, $parente] = self::INDIRECTES[$table];

        $query->whereIn("$table.$colonne", DB::table($parente)->select('id')->where('etablissement_id', $etablissementId));
    }

    public static function contient(string $table, mixed $id, int $etablissementId): bool
    {
        $query = DB::table($table)->where("$table.id", $id);
        self::appliquer($query, $table, $etablissementId);

        return $query->exists();
    }
}
