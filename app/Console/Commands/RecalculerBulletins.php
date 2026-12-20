<?php

namespace App\Console\Commands;

use App\Models\Bulletin;
use App\Models\Etablissement;
use App\Services\CalculBulletinService;
use App\Support\EtablissementCourant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RecalculerBulletins extends Command
{
    protected $signature = 'bulletins:recalculer {--appliquer : Enregistrer les nouvelles moyennes (sinon, montrer seulement les écarts)}';

    protected $description = 'Compare les moyennes des bulletins aux notes saisies et, sur demande, les corrige avec les rangs';

    public function handle(CalculBulletinService $calcul, EtablissementCourant $courant): int
    {
        $ecarts = collect();
        $sansNote = 0;

        foreach (Etablissement::query()->get() as $ecole) {
            $courant->pour($ecole, function () use ($calcul, $ecole, $ecarts, &$sansNote) {
                foreach (Bulletin::query()->with(['eleve', 'classe'])->orderBy('id')->get() as $bulletin) {
                    $moyenne = $calcul->pourBulletin($bulletin)['moyenne'];

                    // Sans aucune note saisie, le bulletin a été rempli à la main : on n'y touche pas.
                    if ($moyenne === null) {
                        $sansNote++;
                    } elseif (abs($moyenne - (float) $bulletin->moyenne_generale) >= 0.01) {
                        $ecarts->push(['ecole' => $ecole, 'bulletin' => $bulletin, 'moyenne' => $moyenne]);
                    }
                }
            });
        }

        if ($sansNote) {
            $this->line("$sansNote bulletin(s) sans note saisie : laissé(s) tel(s) quel(s).");
        }

        if ($ecarts->isEmpty()) {
            $this->info('Toutes les moyennes correspondent aux notes.');

            return self::SUCCESS;
        }

        $this->table(['Bulletin', 'Élève', 'Classe', 'Période', 'État', 'Moyenne actuelle', 'Moyenne recalculée'], $ecarts->map(fn ($e) => [
            $e['bulletin']->id, trim("{$e['bulletin']->eleve?->nom} {$e['bulletin']->eleve?->prenom}"), $e['bulletin']->classe?->nom, $e['bulletin']->periode, $e['bulletin']->status, $e['bulletin']->moyenne_generale, $e['moyenne'],
        ]));

        if (!$this->option('appliquer')) {
            $this->warn($ecarts->count() . ' bulletin(s) à corriger. Rien n\'a été modifié. Pour enregistrer : php artisan bulletins:recalculer --appliquer');

            return self::SUCCESS;
        }

        $fichier = storage_path('app/bulletins-avant-recalcul-' . now()->format('Y-m-d-His') . '.json');
        file_put_contents($fichier, DB::table('bulletins')->get()->toJson(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) || abort(500, 'Copie des bulletins impossible.');
        chmod($fichier, 0600);

        DB::transaction(function () use ($ecarts, $calcul, $courant) {
            foreach ($ecarts as $e) {
                $courant->pour($e['ecole'], fn () => $e['bulletin']->update(['moyenne_generale' => $e['moyenne']]));
            }

            $ecarts->unique(fn ($e) => "{$e['bulletin']->classe_id}|{$e['bulletin']->annee_scolaire_id}|{$e['bulletin']->periode}")
                ->each(fn ($e) => $courant->pour($e['ecole'], fn () => $calcul->calculerRangs($e['bulletin']->classe_id, $e['bulletin']->annee_scolaire_id, $e['bulletin']->periode)));
        });

        $this->info($ecarts->count() . " bulletin(s) corrigé(s), rangs recalculés. Anciennes valeurs : $fichier");
        $this->line('Les appréciations générales n\'ont pas été changées : relisez celles des bulletins corrigés.');

        return self::SUCCESS;
    }
}
