<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Modèle et couleurs de la carte scolaire, choisis par chaque école. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('etablissements', function (Blueprint $table) {
            $table->string('carte_modele', 20)->default('classique')->after('couleur');
            $table->string('carte_couleur', 7)->nullable()->after('carte_modele');
            $table->string('carte_couleur2', 7)->nullable()->after('carte_couleur');
        });
    }

    public function down(): void
    {
        Schema::table('etablissements', function (Blueprint $table) {
            $table->dropColumn(['carte_modele', 'carte_couleur', 'carte_couleur2']);
        });
    }
};
