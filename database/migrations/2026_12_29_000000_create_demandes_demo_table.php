<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Demandes de démonstration envoyées depuis le site de présentation. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demandes_demo', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 120);
            $table->string('fonction', 120)->nullable();
            $table->string('ecole', 160);
            $table->string('pays', 80);
            $table->string('ville', 80)->nullable();
            $table->string('effectif', 20)->nullable();
            $table->string('telephone', 40);
            $table->string('email', 160);
            $table->text('message')->nullable();
            $table->timestamp('traitee_le')->nullable();
            $table->timestamps();
            $table->index('traitee_le');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demandes_demo');
    }
};
