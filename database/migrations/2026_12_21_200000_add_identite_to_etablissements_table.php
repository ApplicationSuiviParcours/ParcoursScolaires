<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Identité reprise sur les bulletins, certificats et listes.
 */
return new class extends Migration
{
    private const COLONNES = ['devise', 'boite_postale', 'pays', 'tutelle', 'responsable_nom', 'responsable_titre', 'logo', 'cachet', 'signature'];

    public function up(): void
    {
        if (!Schema::hasColumn('etablissements', 'devise')) {
            Schema::table('etablissements', function (Blueprint $table) {
                $table->string('devise')->nullable()->after('type');
                $table->string('boite_postale', 50)->nullable()->after('adresse');
                $table->string('pays')->nullable()->after('ville');
                $table->text('tutelle')->nullable()->after('pays');
                $table->string('responsable_nom')->nullable()->after('numero_autorisation');
                $table->string('responsable_titre', 100)->nullable()->after('responsable_nom');
                $table->string('logo')->nullable()->after('responsable_titre');
                $table->string('cachet')->nullable()->after('logo');
                $table->string('signature')->nullable()->after('cachet');
            });
        }

        // Cette identité était écrite en dur dans les modèles de documents : l'école qui
        // s'en servait la conserve. Une école déjà renommée ou sans élève n'est pas touchée.
        $ecole = DB::table('etablissements')->orderBy('id')->first();

        if ($ecole && $ecole->nom === 'Établissement principal' && DB::table('eleves')->where('etablissement_id', $ecole->id)->exists()) {
            $anciennes = [
                'sigle' => 'JEAN PIAGET',
                'devise' => 'Excellence - Discipline - Succès',
                'boite_postale' => '20256',
                'telephone' => '66327443 / 74145088',
                'email' => 'jeanpiaget094@gmail.com',
                'pays' => 'République du Gabon',
                'tutelle' => "Ministère de l'Éducation Nationale, chargé de la Formation Civique\nSecrétariat Général\nDirection d'Académie Provinciale",
            ];

            DB::table('etablissements')->where('id', $ecole->id)->update(
                ['nom' => 'École Privée Laïque Jean Piaget']
                + array_filter($anciennes, fn ($colonne) => blank($ecole->$colonne), ARRAY_FILTER_USE_KEY)
            );
        }
    }

    public function down(): void
    {
        Schema::table('etablissements', fn (Blueprint $table) => $table->dropColumn(self::COLONNES));
    }
};
