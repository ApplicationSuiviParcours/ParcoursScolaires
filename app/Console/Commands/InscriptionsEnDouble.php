<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * À utiliser avant la mise à jour de la base : n'emploie que des tables et colonnes de l'ancienne version.
 */
class InscriptionsEnDouble extends Command
{
    private const ACTIVES = ['1', 'inscrit', 'active'];

    protected $signature = 'inscriptions:doublons {--garder=* : Numéro de l\'inscription à garder ; les autres de l\'élève, pour la même année, sont désactivées}';

    protected $description = 'Montre les élèves inscrits plusieurs fois la même année, et garde l\'inscription choisie';

    public function handle(): int
    {
        foreach ($this->option('garder') as $id) {
            if (!$this->garder((int) $id)) {
                return self::FAILURE;
            }
        }

        $doublons = $this->actives()->select('eleve_id', 'annee_scolaire_id')->groupBy('eleve_id', 'annee_scolaire_id')->havingRaw('COUNT(*) > 1')->get();

        if ($doublons->isEmpty()) {
            $this->info('Aucun élève n\'est inscrit deux fois la même année.');

            return self::SUCCESS;
        }

        $lignes = $doublons->flatMap(fn ($d) => $this->actives()->where('eleve_id', $d->eleve_id)->where('annee_scolaire_id', $d->annee_scolaire_id)->orderBy('id')->get())
            ->map(function ($i) {
                $eleve = DB::table('eleves')->find($i->eleve_id);

                return [$i->id, trim("$eleve?->nom $eleve?->prenom"), DB::table('annee_scolaires')->where('id', $i->annee_scolaire_id)->value('nom'),
                    DB::table('classes')->where('id', $i->classe_id)->value('nom'), substr((string) $i->date_inscription, 0, 10),
                    DB::table('notes')->join('evaluations', 'evaluations.id', '=', 'notes.evaluation_id')->where('notes.eleve_id', $i->eleve_id)->where('evaluations.classe_id', $i->classe_id)->count()];
            });

        $this->warn($doublons->count() . ' élève(s) inscrit(s) plusieurs fois la même année. Pour chacun, gardez la bonne classe :');
        $this->table(['Inscription', 'Élève', 'Année', 'Classe', 'Date', 'Notes dans cette classe'], $lignes);
        $this->line('Exemple : php artisan inscriptions:doublons --garder=' . $lignes->first()[0]);

        return self::FAILURE;
    }

    private function garder(int $id): bool
    {
        $bonne = $this->actives()->where('id', $id)->first();

        if (!$bonne) {
            $this->error("L'inscription $id n'existe pas ou n'est pas active.");

            return false;
        }

        $autres = $this->actives()->where('eleve_id', $bonne->eleve_id)->where('annee_scolaire_id', $bonne->annee_scolaire_id)->where('id', '<>', $id)->pluck('id');

        DB::transaction(function () use ($bonne, $autres) {
            DB::table('inscriptions')->whereIn('id', $autres)->update(['statut' => '0', 'updated_at' => now()]);

            // La classe affichée sur la fiche suit l'inscription gardée, si elle pointait vers une de celles qu'on retire.
            if ($autres->isNotEmpty()) {
                DB::table('eleves')->where('id', $bonne->eleve_id)
                    ->whereIn('classe_id', DB::table('inscriptions')->whereIn('id', $autres)->pluck('classe_id'))->update(['classe_id' => $bonne->classe_id, 'updated_at' => now()]);
            }
        });

        $this->info("Inscription $id gardée. Désactivée(s) : " . ($autres->implode(', ') ?: 'aucune') . '.');

        return true;
    }

    private function actives()
    {
        return DB::table('inscriptions')->whereIn('statut', self::ACTIVES);
    }
}
