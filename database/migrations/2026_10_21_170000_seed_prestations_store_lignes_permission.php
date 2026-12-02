<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles') || ! Schema::hasTable('permission_role')) {
            return;
        }

        $name = 'prestations.storeLignes';
        $now = now();
        $existing = DB::table('permissions')->where('name', $name)->first();
        $permId = $existing
            ? $existing->id
            : DB::table('permissions')->insertGetId([
                'name' => $name,
                'label' => 'Enregistrer les lignes de prestation',
                'groupe' => 'prestations',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

        $roles = ['admin', 'admin_contrats', 'conducteur_travaux', 'dg', 'gestion_projets', 'raf', 'rt'];

        foreach ($roles as $roleName) {
            $role = DB::table('roles')->where('name', $roleName)->first();
            if (! $role) {
                continue;
            }
            $exists = DB::table('permission_role')
                ->where('role_id', $role->id)
                ->where('permission_id', $permId)
                ->exists();
            if (! $exists) {
                DB::table('permission_role')->insert([
                    'role_id' => $role->id,
                    'permission_id' => $permId,
                ]);
            }
        }
    }

    public function down(): void
    {
    }
};
