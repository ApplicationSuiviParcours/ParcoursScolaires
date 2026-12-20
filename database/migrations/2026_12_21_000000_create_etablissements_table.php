<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Plusieurs écoles sur une seule installation. Les données existantes sont rattachées
 * à un premier établissement. Chaque étape vérifie l'état de la base : la migration
 * peut être relancée si elle a été interrompue.
 */
return new class extends Migration
{
    private const TABLES = ['users', 'annee_scolaires', 'classes', 'matieres', 'eleves', 'enseignants', 'parent_eleves'];

    public function up(): void
    {
        if (!Schema::hasTable('etablissements')) {
            Schema::create('etablissements', function (Blueprint $table) {
                $table->id();
                $table->string('nom');
                $table->string('sigle', 30)->nullable();
                $table->string('type', 20)->default('complexe');
                $table->string('adresse')->nullable();
                $table->string('ville')->nullable();
                $table->string('telephone', 50)->nullable();
                $table->string('email')->nullable();
                $table->string('site_web')->nullable();
                $table->string('numero_autorisation', 100)->nullable();
                $table->string('prefixe_matricule', 10)->unique();
                $table->boolean('actif')->default(true);
                $table->timestamps();
            });
        }

        $principal = DB::table('etablissements')->min('id') ?? DB::table('etablissements')->insertGetId([
            'nom' => 'Établissement principal',
            'prefixe_matricule' => 'EP',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (self::TABLES as $nom) {
            if (!Schema::hasColumn($nom, 'etablissement_id')) {
                Schema::table($nom, function (Blueprint $table) {
                    $table->foreignId('etablissement_id')->nullable()->after('id')->constrained('etablissements')->restrictOnDelete();
                });
            }

            DB::table($nom)->whereNull('etablissement_id')->update(['etablissement_id' => $principal]);

            // Seul un compte super administrateur n'a pas d'établissement.
            if ($nom !== 'users') {
                Schema::table($nom, function (Blueprint $table) {
                    $table->unsignedBigInteger('etablissement_id')->nullable(false)->change();
                });
            }
        }

        // Deux écoles peuvent utiliser le même code de matière (MATH).
        foreach (Schema::getIndexes('matieres') as $index) {
            if ($index['unique'] && !$index['primary'] && $index['columns'] === ['code']) {
                Schema::table('matieres', fn (Blueprint $table) => $table->dropUnique($index['name']));
            }
        }

        if (!Schema::hasIndex('matieres', ['etablissement_id', 'code'], 'unique')) {
            Schema::table('matieres', fn (Blueprint $table) => $table->unique(['etablissement_id', 'code']));
        }
    }

    public function down(): void
    {
        if (DB::table('etablissements')->count() > 1) {
            throw new RuntimeException('Retour impossible : plusieurs établissements existent, leurs données seraient mélangées.');
        }

        // La clé étrangère s'appuie sur l'index (etablissement_id, code) : elle part en premier.
        foreach (self::TABLES as $nom) {
            Schema::table($nom, fn (Blueprint $table) => $table->dropForeign(['etablissement_id']));
        }

        Schema::table('matieres', function (Blueprint $table) {
            $table->dropUnique(['etablissement_id', 'code']);
            $table->unique('code');
        });

        foreach (self::TABLES as $nom) {
            Schema::table($nom, fn (Blueprint $table) => $table->dropColumn('etablissement_id'));
        }

        Schema::dropIfExists('etablissements');
    }
};
