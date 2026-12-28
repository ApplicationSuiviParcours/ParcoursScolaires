<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cartes scolaires déclarées perdues. Chaque déclaration rend la carte non valable au scan
 * et la carte suivante porte le numéro d'après.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cartes_perdues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annee_scolaires')->cascadeOnDelete();
            $table->unsignedSmallInteger('numero');
            $table->foreignId('declaree_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['eleve_id', 'annee_scolaire_id', 'numero']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cartes_perdues');
    }
};
