<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Abonnement des écoles à la plateforme. Une école sans abonnement n'est soumise à aucune limite.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formules', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 60)->unique();
            $table->unsignedBigInteger('prix');
            $table->unsignedTinyInteger('duree_mois')->default(12);
            $table->unsignedInteger('max_eleves')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('abonnements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->foreignId('formule_id')->nullable()->constrained('formules')->nullOnDelete();
            // Conditions figées au moment de la souscription
            $table->string('formule_nom', 60);
            $table->unsignedInteger('max_eleves')->nullable();
            $table->unsignedBigInteger('montant');
            $table->date('debut');
            $table->date('fin');
            $table->string('mode', 20);
            $table->string('reference', 100)->nullable();
            $table->string('enregistre_par');
            $table->dateTime('annule_le')->nullable();
            $table->string('annule_par')->nullable();
            $table->string('annule_motif')->nullable();
            $table->timestamps();
            $table->index(['etablissement_id', 'fin']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abonnements');
        Schema::dropIfExists('formules');
    }
};
