<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Ajoute les droits « Créer » / « Enregistrer » pour déboursé chantier et déboursé sec,
     * puis les rattache aux rôles qui ont déjà l'accès liste / génération.
     */
    public function up(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('permissions') || ! DB::getSchemaBuilder()->hasTable('roles')) {
            return;
        }

        $newPermissions = [
            'debourse-chantier.create' => 'Déboursé chantier › Générer',
            'contrats.debourse-chantier.store' => 'Contrats › Déboursé chantier › Générer',
            'debourse-sec.create' => 'Déboursé sec › Générer',
            'contrats.debourse-sec.store' => 'Contrats › Déboursé sec › Générer',
        ];

        $permissionIds = [];
        foreach ($newPermissions as $name => $label) {
            $existing = DB::table('permissions')->where('name', $name)->first();
            if ($existing) {
                $permissionIds[$name] = $existing->id;
                continue;
            }

            $permissionIds[$name] = DB::table('permissions')->insertGetId([
                'name' => $name,
                'label' => $label,
                'groupe' => Str::before($name, '.') ?: 'divers',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $roleKeys = DB::table('roles')->pluck('id', 'name');

        foreach ($roleKeys as $roleName => $roleId) {
            $shouldAttach = $roleName === 'admin';

            if (! $shouldAttach) {
                $hasRelated = DB::table('permission_role')
                    ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
                    ->where('permission_role.role_id', $roleId)
                    ->whereIn('permissions.name', [
                        'debourse-chantier.generate',
                        'contrats.debourse-chantier.index',
                        'debourse-sec.generate',
                        'contrats.debourse-sec.index',
                    ])
                    ->exists();
                $shouldAttach = $hasRelated;
            }

            if (! $shouldAttach) {
                continue;
            }

            foreach ($permissionIds as $permId) {
                $exists = DB::table('permission_role')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $permId)
                    ->exists();
                if (! $exists) {
                    DB::table('permission_role')->insert([
                        'role_id' => $roleId,
                        'permission_id' => $permId,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('permissions')) {
            return;
        }

        $names = [
            'debourse-chantier.create',
            'contrats.debourse-chantier.store',
            'debourse-sec.create',
            'contrats.debourse-sec.store',
        ];

        $ids = DB::table('permissions')->whereIn('name', $names)->pluck('id');
        if ($ids->isNotEmpty() && DB::getSchemaBuilder()->hasTable('permission_role')) {
            DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        }
        DB::table('permissions')->whereIn('name', $names)->delete();
    }
};
