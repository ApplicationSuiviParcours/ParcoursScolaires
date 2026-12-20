<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Inscription;
use App\Models\Eleve;
use App\Models\Classe;
use App\Models\AnneeScolaire;
use Carbon\Carbon;

class InscriptionSeeder extends Seeder
{
    /**
     * Inscrit les élèves qui n'ont pas encore d'inscription active
     */
    public function run(): void
    {
        $eleves = Eleve::take(10)->get();
        $classes = Classe::take(10)->get();
        $annee = AnneeScolaire::where('active', true)->first();

        if ($eleves->isEmpty() || $classes->isEmpty() || !$annee) {
            $this->command->error('❌ Need eleves, classes, annee');
            return;
        }

        $this->command->info('🔄 Creating missing inscriptions...');

        $created = 0;
        foreach ($eleves as $index => $eleve) {
            // EleveSeeder a déjà inscrit cet élève cette année
            if (Inscription::actives()->where('eleve_id', $eleve->id)->where('annee_scolaire_id', $annee->id)->exists()) {
                continue;
            }

            $classe = $classes[$index % $classes->count()];
            
            Inscription::create([
                'eleve_id' => $eleve->id,
                'classe_id' => $classe->id,
                'annee_scolaire_id' => $annee->id,
                'date_inscription' => $annee->date_debut,
                'statut' => true,
                'observation' => 'Inscription normale',
            ]);

            $created++;
            $this->command->line("✅ {$eleve->prenom} {$eleve->nom} → {$classe->nom_complet}");
        }

        $this->command->info("✅ {$created} inscriptions created!");
    }
}