<?php

namespace App\Console\Commands;

use App\Models\Etablissement;
use App\Models\FraisEleve;
use App\Services\RelanceService;
use App\Support\EtablissementCourant;
use Illuminate\Console\Command;

class RelancerPaiements extends Command
{
    protected $signature = 'paiements:relancer';

    protected $description = 'Relance une fois les parents de chaque tranche en retard, selon le délai choisi par chaque école';

    public function handle(EtablissementCourant $courant, RelanceService $relance): int
    {
        foreach (Etablissement::query()->where('actif', true)->whereNotNull('relance_jours')->get() as $ecole) {
            $r = $courant->pour($ecole, fn () => $relance->relancer(
                FraisEleve::query()->enRetard()->whereNull('relance_le')
                    ->whereDate('date_limite', '<=', today()->subDays($ecole->relance_jours))
                    ->whereHas('anneeScolaire', fn ($q) => $q->where('active', true))
            ));

            $this->info("$ecole->nom : {$r['eleves']} élève(s), {$r['parents']} parent(s) prévenu(s).");
        }

        return self::SUCCESS;
    }
}
