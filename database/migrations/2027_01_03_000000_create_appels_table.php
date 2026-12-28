<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Trace de chaque appel fait, même quand toute la classe est présente :
 * l'administration voit quels cours ont eu leur appel et lesquels l'attendent encore.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annee_scolaires')->cascadeOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('matiere_id')->nullable()->constrained('matieres')->cascadeOnDelete();
            $table->foreignId('enseignant_id')->nullable()->constrained('enseignants')->nullOnDelete();
            $table->date('date');
            $table->time('heure_debut');
            $table->time('heure_fin')->nullable();
            $table->unsignedSmallInteger('absents')->default(0);
            $table->foreignId('fait_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['etablissement_id', 'date']);
            $table->index(['classe_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appels');
    }
};
