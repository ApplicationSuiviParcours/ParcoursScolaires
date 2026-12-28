<?php

use App\Models\ParentEleve;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Les parents se connectent à l'application avec leur numéro : on garde ses seuls chiffres pour le retrouver. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parent_eleves', function (Blueprint $table) {
            $table->string('telephone_normalise', 20)->nullable()->after('telephone')->index();
        });

        DB::table('parent_eleves')->select('id', 'telephone')->orderBy('id')->lazy()->each(fn ($p) => DB::table('parent_eleves')
            ->where('id', $p->id)->update(['telephone_normalise' => ParentEleve::normaliserTelephone($p->telephone)]));
    }

    public function down(): void
    {
        Schema::table('parent_eleves', function (Blueprint $table) {
            $table->dropIndex(['telephone_normalise']);
            $table->dropColumn('telephone_normalise');
        });
    }
};
