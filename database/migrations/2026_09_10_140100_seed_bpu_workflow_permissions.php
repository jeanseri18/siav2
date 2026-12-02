<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('permissions') || ! DB::getSchemaBuilder()->hasTable('roles')) {
            return;
        }

        $map = [
            'bpu.workflow.enregistrer' => ['rt', 'admin'],
            'bpu.workflow.approuver' => ['raf', 'admin'],
            'bpu.workflow.valider' => ['dg', 'admin'],
            'bpu.workflow.deverrouiller' => ['dg', 'admin'],
        ];

        $roleIds = DB::table('roles')->pluck('id', 'name');
        $now = now();

        foreach ($map as $permName => $roles) {
            $perm = DB::table('permissions')->where('name', $permName)->first();
            if (! $perm) {
                $permId = DB::table('permissions')->insertGetId([
                    'name' => $permName,
                    'label' => Str::of($permName)->replace('.', ' › ')->replace('-', ' ')->title()->toString(),
                    'groupe' => 'bpu',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $permId = $perm->id;
            }

            foreach ($roles as $roleName) {
                if (! isset($roleIds[$roleName])) {
                    continue;
                }
                $exists = DB::table('permission_role')
                    ->where('role_id', $roleIds[$roleName])
                    ->where('permission_id', $permId)
                    ->exists();
                if (! $exists) {
                    DB::table('permission_role')->insert([
                        'role_id' => $roleIds[$roleName],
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
            'bpu.workflow.enregistrer',
            'bpu.workflow.approuver',
            'bpu.workflow.valider',
            'bpu.workflow.deverrouiller',
        ];
        $ids = DB::table('permissions')->whereIn('name', $names)->pluck('id');
        if ($ids->isNotEmpty() && DB::getSchemaBuilder()->hasTable('permission_role')) {
            DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        }
        DB::table('permissions')->whereIn('name', $names)->delete();
    }
};
