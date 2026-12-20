<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Journal des actions sensibles, et file d'attente des e-mails de relance. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_actions', function (Blueprint $table) {
            $table->id();
            // Vide : action de la plateforme, visible du super administrateur seulement
            $table->foreignId('etablissement_id')->nullable()->constrained('etablissements')->nullOnDelete();
            // Sans clé étrangère : la ligne doit survivre à la suppression du compte
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('auteur');
            $table->string('action', 30);
            $table->string('objet', 40);
            $table->unsignedBigInteger('objet_id')->nullable();
            $table->string('description', 500);
            $table->json('details')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['etablissement_id', 'created_at']);
            $table->index('created_at');
        });

        if (!Schema::hasTable('jobs')) {
            Schema::create('jobs', function (Blueprint $table) {
                $table->id();
                $table->string('queue')->index();
                $table->longText('payload');
                $table->unsignedTinyInteger('attempts');
                $table->unsignedInteger('reserved_at')->nullable();
                $table->unsignedInteger('available_at');
                $table->unsignedInteger('created_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('journal_actions');
    }
};
