<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Réglages scolaires propres à chaque école. Les valeurs par défaut sont celles
 * que l'application appliquait à tout le monde.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('etablissements', function (Blueprint $table) {
            $table->string('systeme_periodes', 20)->default('trimestre')->after('prefixe_matricule');
            $table->unsignedSmallInteger('note_max')->default(20)->after('systeme_periodes');
            $table->decimal('seuil_passage', 5, 2)->default(10)->after('note_max');
            $table->string('monnaie', 10)->default('FCFA')->after('seuil_passage');
        });
    }

    public function down(): void
    {
        Schema::table('etablissements', fn (Blueprint $table) => $table->dropColumn(['systeme_periodes', 'note_max', 'seuil_passage', 'monnaie']));
    }
};
