<?php

namespace App\Services;

use App\Models\Eleve;
use App\Models\Evaluation;
use App\Models\Inscription;
use App\Models\Note;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Import des notes d'une évaluation depuis un fichier Excel ou CSV.
 * Tout ou rien : à la moindre ligne en erreur, aucune note n'est enregistrée.
 */
class ImportNotesService
{
    private const ERREURS_AFFICHEES = 15;

    /** Élèves activement inscrits dans la classe de l'évaluation, la même année. */
    public function eleves(Evaluation $evaluation): Collection
    {
        return Eleve::query()
            ->whereIn('id', Inscription::query()->actives()
                ->where('classe_id', $evaluation->classe_id)
                ->where('annee_scolaire_id', $evaluation->annee_scolaire_id)
                ->select('eleve_id'))
            ->orderBy('nom')->orderBy('prenom')
            ->get();
    }

    /**
     * @return array{creees: int, modifiees: int, conservees: int, sans_note: int}
     */
    public function importer(Evaluation $evaluation, UploadedFile $fichier, bool $remplacer): array
    {
        $lignes = Excel::toArray(new class implements Import {}, $fichier)[0] ?? [];
        $entetes = array_map(fn ($titre) => Str::slug((string) $titre, '_'), array_shift($lignes) ?? []);

        $this->verifierEntetes($entetes);

        $eleves = $this->eleves($evaluation);
        $bareme = Evaluation::baremePour($evaluation->id);
        $notes = [];
        $erreurs = [];
        $sansNote = 0;

        foreach ($lignes as $index => $ligne) {
            $numero = $index + 2;
            $valeurs = [];
            foreach ($entetes as $colonne => $titre) {
                $valeurs[$titre] ??= trim((string) ($ligne[$colonne] ?? ''));
            }

            if (implode('', $valeurs) === '') {
                continue;
            }

            $eleve = $this->trouverEleve($eleves, $valeurs);
            if (is_string($eleve)) {
                $erreurs[] = "Ligne $numero : $eleve";
                continue;
            }

            if ($valeurs['note'] === '') {
                $sansNote++;
                continue;
            }

            $note = str_replace(',', '.', $valeurs['note']);
            if (!is_numeric($note) || $note < 0 || $note > $bareme) {
                $erreurs[] = "Ligne $numero : la note « {$valeurs['note']} » doit être un nombre entre 0 et $bareme.";
                continue;
            }

            if (isset($notes[$eleve->id])) {
                $erreurs[] = "Ligne $numero : {$eleve->prenom} {$eleve->nom} apparaît plusieurs fois.";
                continue;
            }

            $notes[$eleve->id] = [
                'note' => (float) $note,
                'observation' => ($valeurs['observation'] ?? '') !== '' ? Str::limit($valeurs['observation'], 250, '') : null,
            ];
        }

        if ($erreurs) {
            $reste = count($erreurs) - self::ERREURS_AFFICHEES;
            $erreurs = array_slice($erreurs, 0, self::ERREURS_AFFICHEES);
            if ($reste > 0) {
                $erreurs[] = "… et $reste autre(s) erreur(s).";
            }
            throw ValidationException::withMessages(['fichier' => ['Aucune note importée. Corrigez le fichier puis recommencez.', ...$erreurs]]);
        }

        if (!$notes) {
            throw ValidationException::withMessages(['fichier' => 'Le fichier ne contient aucune note.']);
        }

        return DB::transaction(function () use ($evaluation, $notes, $remplacer, $sansNote) {
            $bilan = ['creees' => 0, 'modifiees' => 0, 'conservees' => 0, 'sans_note' => $sansNote];
            $existantes = Note::where('evaluation_id', $evaluation->id)->whereIn('eleve_id', array_keys($notes))->get()->keyBy('eleve_id');

            foreach ($notes as $eleveId => $donnees) {
                if (!$existante = $existantes->get($eleveId)) {
                    Note::create($donnees + ['eleve_id' => $eleveId, 'evaluation_id' => $evaluation->id]);
                    $bilan['creees']++;
                } elseif ($remplacer) {
                    $existante->update(['note' => $donnees['note'], 'observation' => $donnees['observation'] ?? $existante->observation]);
                    $bilan['modifiees']++;
                } else {
                    $bilan['conservees']++;
                }
            }

            return $bilan;
        });
    }

    private function verifierEntetes(array $entetes): void
    {
        $identifiable = in_array('matricule', $entetes, true)
            || (in_array('nom', $entetes, true) && in_array('prenom', $entetes, true));

        if (!$identifiable || !in_array('note', $entetes, true)) {
            throw ValidationException::withMessages([
                'fichier' => 'La première ligne doit contenir les titres « matricule » (ou « nom » et « prenom ») et « note ».',
            ]);
        }
    }

    /** Retourne l'élève, ou le message d'erreur. */
    private function trouverEleve(Collection $eleves, array $valeurs): Eleve|string
    {
        if (($valeurs['matricule'] ?? '') !== '') {
            return $eleves->first(fn (Eleve $e) => strcasecmp((string) $e->matricule, $valeurs['matricule']) === 0)
                ?? "le matricule « {$valeurs['matricule']} » ne correspond à aucun élève inscrit dans la classe.";
        }

        $nomComplet = trim(($valeurs['nom'] ?? '') . ' ' . ($valeurs['prenom'] ?? ''));
        $trouves = $eleves->filter(fn (Eleve $e) => Str::slug("$e->nom $e->prenom") === Str::slug($nomComplet));

        return match ($trouves->count()) {
            1 => $trouves->first(),
            0 => "« $nomComplet » ne correspond à aucun élève inscrit dans la classe.",
            default => "plusieurs élèves s'appellent « $nomComplet », indiquez le matricule.",
        };
    }
}
