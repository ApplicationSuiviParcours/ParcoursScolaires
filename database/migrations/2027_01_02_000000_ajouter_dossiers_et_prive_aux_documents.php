<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Dossiers de documents de l'école, et documents privés (visibles seulement par leur auteur). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_dossiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->string('nom', 80);
            $table->timestamps();
            $table->unique(['etablissement_id', 'nom']);
        });

        Schema::table('documents', function (Blueprint $table) {
            $table->foreignId('dossier_id')->nullable()->after('etablissement_id')->constrained('document_dossiers')->nullOnDelete();
            $table->boolean('prive')->default(false)->after('version');
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dossier_id');
            $table->dropColumn('prive');
        });
        Schema::dropIfExists('document_dossiers');
    }
};
