<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Frais de scolarité, échéanciers, encaissements et reçus.
 * Tous les montants sont des entiers, sans centimes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('types_frais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->restrictOnDelete();
            $table->string('nom', 100);
            $table->string('categorie', 20);
            $table->boolean('obligatoire')->default(true);
            $table->boolean('actif')->default(true);
            $table->timestamps();
            $table->unique(['etablissement_id', 'nom']);
        });

        Schema::create('grilles_tarifaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->restrictOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annee_scolaires')->restrictOnDelete();
            $table->foreignId('type_frais_id')->constrained('types_frais')->restrictOnDelete();
            $table->string('niveau')->nullable();
            $table->foreignId('classe_id')->nullable()->constrained('classes')->restrictOnDelete();
            $table->unsignedBigInteger('montant');
            $table->timestamps();
            $table->index(['annee_scolaire_id', 'type_frais_id']);
        });

        Schema::create('echeances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grille_tarifaire_id')->constrained('grilles_tarifaires')->cascadeOnDelete();
            $table->unsignedTinyInteger('ordre');
            $table->string('libelle', 100);
            $table->unsignedBigInteger('montant');
            $table->date('date_limite');
            $table->timestamps();
        });

        Schema::create('frais_eleves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eleve_id')->constrained('eleves')->restrictOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annee_scolaires')->restrictOnDelete();
            $table->foreignId('type_frais_id')->constrained('types_frais')->restrictOnDelete();
            $table->foreignId('echeance_id')->nullable()->constrained('echeances')->nullOnDelete();
            // Ajouté à la main pour un seul élève, hors de toute grille
            $table->boolean('ponctuel')->default(false);
            $table->string('libelle');
            $table->unsignedBigInteger('montant');
            $table->unsignedBigInteger('reduction')->default(0);
            $table->string('motif_reduction')->nullable();
            $table->string('reduction_par')->nullable();
            $table->unsignedBigInteger('montant_net');
            $table->unsignedBigInteger('montant_paye')->default(0);
            $table->date('date_limite');
            $table->date('relance_le')->nullable();
            $table->timestamps();
            $table->unique(['eleve_id', 'echeance_id']);
            $table->index(['annee_scolaire_id', 'eleve_id']);
            $table->index('date_limite');
        });

        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->restrictOnDelete();
            $table->foreignId('eleve_id')->constrained('eleves')->restrictOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annee_scolaires')->restrictOnDelete();
            $table->unsignedSmallInteger('exercice');
            $table->unsignedInteger('sequence');
            $table->string('numero', 30);
            $table->unsignedBigInteger('montant');
            $table->date('date_paiement');
            $table->string('mode', 20);
            $table->string('reference', 100)->nullable();
            $table->string('payeur')->nullable();
            $table->string('observation')->nullable();
            // Copie figée au moment du paiement : un reçu réimprimé reste identique.
            $table->json('detail')->nullable();
            $table->unsignedBigInteger('reste_apres')->default(0);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('caissier');
            $table->uuid('cle_saisie')->nullable()->unique();
            $table->string('statut', 10)->default('valide');
            $table->string('annule_par')->nullable();
            $table->timestamp('annule_le')->nullable();
            $table->string('motif_annulation')->nullable();
            $table->timestamps();
            $table->unique(['etablissement_id', 'exercice', 'sequence']);
            $table->index(['etablissement_id', 'date_paiement']);
            $table->index(['eleve_id', 'annee_scolaire_id']);
        });

        Schema::create('paiement_affectations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paiement_id')->constrained('paiements')->restrictOnDelete();
            $table->foreignId('frais_eleve_id')->constrained('frais_eleves')->restrictOnDelete();
            $table->unsignedBigInteger('montant');
            $table->timestamps();
        });

        Schema::table('etablissements', function (Blueprint $table) {
            $table->unsignedSmallInteger('relance_jours')->nullable()->after('monnaie');
            $table->boolean('bloquer_bulletin')->default(false)->after('relance_jours');
            $table->boolean('bloquer_reinscription')->default(false)->after('bloquer_bulletin');
        });
    }

    public function down(): void
    {
        Schema::table('etablissements', fn (Blueprint $table) => $table->dropColumn(['relance_jours', 'bloquer_bulletin', 'bloquer_reinscription']));

        foreach (['paiement_affectations', 'paiements', 'frais_eleves', 'echeances', 'grilles_tarifaires', 'types_frais'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
