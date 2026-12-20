<?php

namespace App\Console\Commands;

use App\Models\Cours;
use App\Models\Etablissement;
use App\Services\CoursService;
use App\Support\EtablissementCourant;
use Illuminate\Console\Command;

class PublierCours extends Command
{
    protected $signature = 'cours:notifier';

    protected $description = 'Prévient les élèves des cours programmés qui viennent de devenir visibles';

    public function handle(EtablissementCourant $courant, CoursService $service): int
    {
        foreach (Etablissement::query()->where('actif', true)->get() as $ecole) {
            $courant->pour($ecole, fn () => Cours::query()->visibles()->whereNull('notifie_le')
                ->whereHas('anneeScolaire', fn ($q) => $q->where('active', true))->get()->each(fn (Cours $c) => $service->notifier($c)));
        }

        return self::SUCCESS;
    }
}
