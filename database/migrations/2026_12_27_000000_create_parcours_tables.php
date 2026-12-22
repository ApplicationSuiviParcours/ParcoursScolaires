<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Parcours scolaire : décision de fin d'année sur chaque inscription,
 * et années faites dans d'autres établissements avant l'arrivée de l'élève.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inscriptions', function (Blueprint $table) {
            // admis, redouble, oriente, transfere, exclu, abandon
            $table->string('decision', 20)->nullable()->after('est_redoublant');
            $table->string('decision_motif', 255)->nullable()->after('decision');
            $table->timestamp('decision_le')->nullable()->after('decision_motif');
            // Sans clé étrangère : la décision reste lisible si le compte est supprimé
            $table->unsignedBigInteger('decision_par')->nullable()->after('decision_le');
        });

        Schema::create('parcours_anterieurs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->string('annee', 20);           // ex. 2022-2023
            $table->string('ecole', 150);
            $table->string('ville', 100)->nullable();
            $table->string('classe', 50);
            $table->decimal('moyenne', 5, 2)->nullable(); // sur 20
            $table->string('decision', 20)->nullable();
            $table->string('observation', 255)->nullable();
            $table->timestamps();
            $table->index(['eleve_id', 'annee']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parcours_anterieurs');

        Schema::table('inscriptions', function (Blueprint $table) {
            $table->dropColumn(['decision', 'decision_motif', 'decision_le', 'decision_par']);
        });
    }
};
