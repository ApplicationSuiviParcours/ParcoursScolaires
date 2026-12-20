<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Un élève ne peut avoir qu'une inscription active par année scolaire.
 *
 * La colonne calculée vaut eleve_id si l'inscription est active, sinon NULL :
 * l'index unique ignore donc les inscriptions désactivées, qui restent en historique.
 */
return new class extends Migration
{
    public function up(): void
    {
        $doublons = DB::table('inscriptions')
            ->whereIn('statut', ['1', 'inscrit', 'active'])
            ->select('eleve_id', 'annee_scolaire_id')
            ->groupBy('eleve_id', 'annee_scolaire_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        if ($doublons->isNotEmpty()) {
            throw new RuntimeException(
                'Inscriptions actives en double à désactiver avant cette migration : '
                . $doublons->map(fn ($d) => "élève {$d->eleve_id} (année {$d->annee_scolaire_id})")->implode(', ')
            );
        }

        Schema::table('inscriptions', function (Blueprint $table) {
            $table->unsignedBigInteger('eleve_actif_id')->nullable()
                ->virtualAs("CASE WHEN statut IN ('1', 'inscrit', 'active') THEN eleve_id END");
        });

        Schema::table('inscriptions', function (Blueprint $table) {
            $table->unique(['eleve_actif_id', 'annee_scolaire_id'], 'inscriptions_active_unique');
        });
    }

    public function down(): void
    {
        Schema::table('inscriptions', function (Blueprint $table) {
            $table->dropUnique('inscriptions_active_unique');
        });

        Schema::table('inscriptions', function (Blueprint $table) {
            $table->dropColumn('eleve_actif_id');
        });
    }
};
