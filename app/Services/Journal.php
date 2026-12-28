<?php

namespace App\Services;

use App\Models;
use App\Support\Cloisonnement;
use App\Support\EtablissementCourant;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Qui a fait quoi : suppressions, paiements, annulations, réductions, notes corrigées, comptes et rôles.
 * Les événements des modèles suffisent : un nouvel écran est suivi sans rien ajouter.
 */
class Journal
{
    /** Modèles suivis => nom affiché. */
    public const OBJETS = [
        Models\Abonnement::class => 'Abonnement',
        Models\Absence::class => 'Absence',
        Models\Appel::class => 'Appel',
        Models\AnneeScolaire::class => 'Année scolaire',
        Models\Bulletin::class => 'Bulletin',
        Models\CartePerdue::class => 'Carte scolaire',
        Models\Classe::class => 'Classe',
        Models\Cours::class => 'Cours',
        Models\Document::class => 'Document',
        Models\DocumentDossier::class => 'Dossier de documents',
        Models\Eleve::class => 'Élève',
        Models\EleveParent::class => 'Lien parent-élève',
        Models\EmploiDuTemps::class => 'Emploi du temps',
        Models\Enseignant::class => 'Enseignant',
        Models\Etablissement::class => 'Établissement',
        Models\Evaluation::class => 'Évaluation',
        Models\FraisEleve::class => 'Frais',
        Models\GrilleTarifaire::class => 'Tarif',
        Models\Inscription::class => 'Inscription',
        Models\Matiere::class => 'Matière',
        Models\Note::class => 'Note',
        Models\Paiement::class => 'Paiement',
        Models\ParentEleve::class => 'Parent',
        Models\Reinscription::class => 'Réinscription',
        Models\User::class => 'Compte',
    ];

    public function ecouter(Dispatcher $evenements): void
    {
        foreach (array_keys(self::OBJETS) as $classe) {
            $evenements->listen("eloquent.deleted: $classe", fn (Model $m) => $this->supprime($m));
        }

        foreach ([Models\Paiement::class, Models\Abonnement::class] as $classe) {
            $evenements->listen("eloquent.created: $classe", fn (Model $m) => $this->ecrire('creation', $m, $this->nom($m)));
        }

        foreach ([Models\Paiement::class, Models\Abonnement::class, Models\Note::class, Models\FraisEleve::class, Models\User::class, Models\Etablissement::class] as $classe) {
            $evenements->listen("eloquent.updated: $classe", fn (Model $m) => $this->modifie($m));
        }
    }

    /** Rôles d'un compte, s'ils ont changé. */
    public function roles(Models\User $compte, array $avant, array $apres): void
    {
        sort($avant);
        sort($apres);

        if ($avant !== $apres) {
            $this->ecrire('role', $compte, $this->nom($compte) . ' : ' . ($avant ? implode(', ', $avant) . ' → ' : '') . (implode(', ', $apres) ?: 'aucun rôle'));
        }
    }

    public function ecrire(string $action, Model $objet, string $description, ?array $details = null): void
    {
        try {
            $auteur = Auth::user();

            DB::table('journal_actions')->insert([
                'etablissement_id' => $this->ecole($objet),
                'user_id' => $auteur?->getAuthIdentifier(),
                'auteur' => $auteur?->name ?? 'Système',
                'action' => $action,
                'objet' => self::OBJETS[$objet::class] ?? class_basename($objet),
                'objet_id' => $objet->getKey(),
                'description' => Str::limit($description, 480),
                'details' => $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
                'ip' => app()->runningInConsole() && !app()->runningUnitTests() ? null : request()->ip(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Le travail de l'école ne s'arrête pas pour une ligne de journal, mais la panne doit se voir.
            Log::error("Journal : « $description » non enregistré. " . $e->getMessage());
        }
    }

    private function supprime(Model $m): void
    {
        $this->ecrire('suppression', $m, $this->nom($m), collect($m->getAttributes())
            ->except(['password', 'remember_token', 'created_at', 'updated_at', 'detail'])
            ->filter(fn ($v) => $v !== null && $v !== '')->all());
    }

    private function modifie(Model $m): void
    {
        $avant = fn (string $champ) => $m->getPrevious()[$champ] ?? null;

        match (true) {
            $m instanceof Models\Note && $m->wasChanged('note') => $this->ecrire('modification', $m, $this->nom($m, false) . " : {$this->nombre($avant('note'))} → {$this->nombre($m->note)}"),
            $m instanceof Models\Paiement && $m->wasChanged('statut') => $this->ecrire('annulation', $m, $this->nom($m) . ". Motif : $m->motif_annulation"),
            $m instanceof Models\Abonnement && $m->wasChanged('annule_le') => $this->ecrire('annulation', $m, $this->nom($m) . ". Motif : $m->annule_motif"),
            $m instanceof Models\FraisEleve && $m->wasChanged('reduction') => $this->ecrire('modification', $m, $this->nom($m) . ' : réduction ' . $this->nombre($avant('reduction') ?? 0) . ' → ' . $this->nombre($m->reduction) . ($m->motif_reduction ? " ($m->motif_reduction)" : '')),
            $m instanceof Models\Etablissement && $m->wasChanged('actif') => $this->ecrire('compte', $m, "$m->nom " . ($m->actif ? 'réactivé' : 'désactivé')),
            $m instanceof Models\User => $this->compteModifie($m),
            default => null,
        };
    }

    private function compteModifie(Models\User $compte): void
    {
        if ($compte->wasChanged('is_active')) {
            $this->ecrire('compte', $compte, $this->nom($compte) . ($compte->is_active ? ' : réactivé' : ' : désactivé'));
        }

        // Changer son propre mot de passe n'a rien de sensible pour les autres.
        if ($compte->wasChanged('password') && Auth::check() && Auth::id() !== $compte->id) {
            $this->ecrire('mot_de_passe', $compte, $this->nom($compte) . ' : mot de passe réinitialisé');
        }
    }

    private function nom(Model $m, bool $valeur = true): string
    {
        $eleve = fn () => $m->eleve ? "{$m->eleve->nom} {$m->eleve->prenom} ({$m->eleve->matricule})" : "élève n° $m->eleve_id";

        return match ($m::class) {
            Models\Eleve::class, Models\Enseignant::class, Models\ParentEleve::class => "$m->nom $m->prenom" . ($m->matricule ? " ($m->matricule)" : ''),
            Models\User::class => "$m->name ($m->email)",
            Models\Classe::class, Models\Matiere::class, Models\AnneeScolaire::class, Models\Etablissement::class => (string) $m->nom,
            Models\Evaluation::class => trim("$m->nom - {$m->classe?->nom}", ' -'),
            Models\Cours::class => (string) $m->titre,
            Models\Paiement::class => "$m->numero, {$this->nombre($m->montant)}, {$eleve()}",
            Models\Abonnement::class => "$m->formule_nom, {$this->nombre($m->montant)}",
            Models\FraisEleve::class => "$m->libelle, {$eleve()}",
            Models\Note::class => "{$eleve()}, {$m->evaluation?->nom}" . ($valeur ? " : {$this->nombre($m->note)}" : ''),
            Models\Absence::class => "{$eleve()}, " . $m->date_absence?->format('d/m/Y'),
            Models\Bulletin::class => "{$eleve()}, $m->periode",
            Models\EleveParent::class => "{$eleve()}, " . trim("{$m->parentEleve?->nom} {$m->parentEleve?->prenom}"),
            Models\Inscription::class, Models\Reinscription::class => "{$eleve()}, {$m->classe?->nom} {$m->anneeScolaire?->nom}",
            Models\EmploiDuTemps::class => trim("{$m->classe?->nom} {$m->matiere?->nom}"),
            Models\Appel::class => trim("{$m->classe?->nom} {$m->matiere?->nom}") . ', ' . $m->date?->format('d/m/Y') . ", $m->absents absent(s)",
            default => class_basename($m) . ' n° ' . $m->getKey(),
        };
    }

    private function nombre(mixed $valeur): string
    {
        return $valeur === null ? '?' : rtrim(rtrim(number_format((float) $valeur, 2, ',', ' '), '0'), ',');
    }

    private function ecole(Model $objet): ?int
    {
        if ($objet instanceof Models\Etablissement) {
            return $objet->exists ? $objet->id : null;
        }

        $table = $objet->getTable();

        if (isset(Cloisonnement::INDIRECTES[$table])) {
            [$colonne, $parente] = Cloisonnement::INDIRECTES[$table];
            $id = DB::table($parente)->where('id', $objet->getAttribute($colonne))->value('etablissement_id');
        }

        return ($id ?? $objet->getAttributes()['etablissement_id'] ?? app(EtablissementCourant::class)->filtre()) ?: null;
    }
}
