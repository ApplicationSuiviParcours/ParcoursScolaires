<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Supports de cours en PDF, déposés par les enseignants pour leurs classes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chapitres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enseignant_id')->constrained('enseignants')->restrictOnDelete();
            $table->foreignId('matiere_id')->constrained('matieres')->restrictOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annee_scolaires')->restrictOnDelete();
            $table->string('titre', 150);
            $table->unsignedSmallInteger('ordre')->default(1);
            $table->timestamps();
            $table->unique(['enseignant_id', 'matiere_id', 'annee_scolaire_id', 'titre'], 'chapitres_titre_unique');
        });

        Schema::create('cours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->restrictOnDelete();
            $table->foreignId('enseignant_id')->constrained('enseignants')->restrictOnDelete();
            $table->foreignId('matiere_id')->constrained('matieres')->restrictOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annee_scolaires')->restrictOnDelete();
            $table->foreignId('chapitre_id')->nullable()->constrained('chapitres')->nullOnDelete();
            $table->string('titre', 150);
            $table->text('description')->nullable();
            $table->string('periode', 30)->nullable();
            $table->string('fichier_chemin');
            $table->string('fichier_nom');
            $table->unsignedBigInteger('fichier_taille');
            $table->string('statut', 15)->default('brouillon');
            $table->dateTime('publie_le')->nullable();
            $table->dateTime('notifie_le')->nullable();
            $table->dateTime('masque_le')->nullable();
            $table->string('masque_par')->nullable();
            $table->string('masque_motif')->nullable();
            $table->timestamps();
            $table->index(['etablissement_id', 'annee_scolaire_id', 'statut']);
        });

        Schema::create('cours_classe', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cours_id')->constrained('cours')->cascadeOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->restrictOnDelete();
            $table->unique(['cours_id', 'classe_id']);
        });

        Schema::create('cours_consultations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cours_id')->constrained('cours')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 15);
            $table->timestamp('created_at')->nullable();
            $table->index(['cours_id', 'type']);
        });

        Schema::table('etablissements', function (Blueprint $table) {
            $table->boolean('cours_notifier_parents')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('etablissements', fn (Blueprint $table) => $table->dropColumn('cours_notifier_parents'));
        Schema::dropIfExists('cours_consultations');
        Schema::dropIfExists('cours_classe');
        Schema::dropIfExists('cours');
        Schema::dropIfExists('chapitres');
    }
};
