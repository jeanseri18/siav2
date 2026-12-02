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
            'categories.edit' => ['raf', 'rt', 'dg', 'charge_des_achats', 'admin'],
            'categories.update' => ['raf', 'rt', 'dg', 'charge_des_achats', 'admin'],
        ];

        $roleIds = DB::table('roles')->pluck('id', 'name');
        $now = now();

        foreach ($map as $permName => $roles) {
            $perm = DB::table('permissions')->where('name', $permName)->first();
            if (! $perm) {
                $permId = DB::table('permissions')->insertGetId([
                    'name' => $permName,
                    'label' => Str::of($permName)->replace('.', ' › ')->replace('_', ' ')->replace('-', ' ')->title()->toString(),
                    'groupe' => 'categories',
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

        $names = ['categories.edit', 'categories.update'];
        $ids = DB::table('permissions')->whereIn('name', $names)->pluck('id');
        if ($ids->isNotEmpty() && DB::getSchemaBuilder()->hasTable('permission_role')) {
            DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        }
        DB::table('permissions')->whereIn('name', $names)->delete();
    }
};
