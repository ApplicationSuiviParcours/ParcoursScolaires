<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const ROLES = ['super_admin', 'comptable'];

    public function up(): void
    {
        foreach (self::ROLES as $role) {
            DB::table('roles')->insertOrIgnore(['name' => $role, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $utilises = DB::table('model_has_roles')->select('role_id');
        DB::table('roles')->whereIn('name', self::ROLES)->whereNotIn('id', $utilises)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
