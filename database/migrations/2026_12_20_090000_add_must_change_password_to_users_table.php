<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jusqu'ici, le matricule suffisait pour se connecter. Les jetons et les
     * « se souvenir de moi » obtenus ainsi ne sont donc pas fiables : on les révoque.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Vrai par défaut : tout nouveau compte reçoit un mot de passe provisoire.
            $table->boolean('must_change_password')->default(true)->after('password');
        });

        // Les administrateurs se connectaient déjà avec leur propre mot de passe.
        $adminIds = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('roles.name', 'administrateur')
            ->where('model_has_roles.model_type', \App\Models\User::class)
            ->pluck('model_has_roles.model_id');

        DB::table('users')->whereIn('id', $adminIds)->update(['must_change_password' => false]);
        DB::table('users')->whereNotIn('id', $adminIds)->update(['remember_token' => null]);
        DB::table('personal_access_tokens')->delete();
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('must_change_password');
        });
    }
};
