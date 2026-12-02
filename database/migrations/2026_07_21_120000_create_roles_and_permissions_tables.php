<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Crée les tables roles / permissions / permission_role et les alimente
     * à partir de la configuration existante (config/roles/*.php) afin que
     * les droits actuels soient conservés tels quels.
     */
    public function up(): void
    {
        if (! Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();       // clé technique (ex: caisse)
                $table->string('label')->nullable();     // libellé affiché
                $table->string('description')->nullable();
                $table->boolean('is_system')->default(false); // rôle protégé (non supprimable)
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('permissions')) {
            Schema::create('permissions', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();       // ex: caisse.brouillard
                $table->string('label')->nullable();
                $table->string('groupe')->nullable();    // module (préfixe avant le point)
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('permission_role')) {
            Schema::create('permission_role', function (Blueprint $table) {
                $table->id();
                $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
                $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
                $table->unique(['role_id', 'permission_id']);
            });
        }

        $this->seedFromConfig();
    }

    /**
     * Alimente les tables à partir de config/permissions.php (rôles canoniques).
     */
    protected function seedFromConfig(): void
    {
        $roleLabels = method_exists(User::class, 'roleOptionsForUserManagement')
            ? User::roleOptionsForUserManagement()
            : [];

        // Rôles canoniques (les alias sont normalisés vers ces clés dans le modèle User).
        $roleKeys = [
            'admin',
            'dg',
            'raf',
            'rt',
            'caisse',
            'charge_des_achats',
            'gestionnaire_stock',
            'qse',
            'gestion_projets',
            'comptable',
            'chef_chantier',
            'conducteur_travaux',
        ];

        // 1) Construire le catalogue global des permissions (union de tous les rôles).
        $allPermissions = [];
        foreach ($roleKeys as $roleKey) {
            foreach ((array) config("permissions.{$roleKey}", []) as $perm) {
                if (is_string($perm) && $perm !== '') {
                    $allPermissions[$perm] = true;
                }
            }
        }
        $allPermissions = array_keys($allPermissions);
        sort($allPermissions);

        // 2) Insérer les permissions manquantes.
        $permissionIds = DB::table('permissions')->pluck('id', 'name')->all();
        foreach ($allPermissions as $perm) {
            if (! isset($permissionIds[$perm])) {
                $id = DB::table('permissions')->insertGetId([
                    'name' => $perm,
                    'label' => $this->humanize($perm),
                    'groupe' => Str::before($perm, '.') ?: 'divers',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $permissionIds[$perm] = $id;
            }
        }

        // 3) Insérer les rôles + attacher leurs permissions.
        foreach ($roleKeys as $roleKey) {
            $role = DB::table('roles')->where('name', $roleKey)->first();
            if (! $role) {
                $roleId = DB::table('roles')->insertGetId([
                    'name' => $roleKey,
                    'label' => $roleLabels[$roleKey] ?? Str::title(str_replace('_', ' ', $roleKey)),
                    'description' => null,
                    'is_system' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $roleId = $role->id;
            }

            $perms = ($roleKey === 'admin')
                ? $allPermissions
                : (array) config("permissions.{$roleKey}", []);

            // Lignes déjà présentes pour ce rôle (idempotence).
            $existingPermIds = DB::table('permission_role')
                ->where('role_id', $roleId)
                ->pluck('permission_id')
                ->flip();

            // Déduplication par id de permission (les fichiers config peuvent contenir des doublons).
            $rows = [];
            foreach ($perms as $perm) {
                if (! is_string($perm) || $perm === '' || ! isset($permissionIds[$perm])) {
                    continue;
                }
                $permId = $permissionIds[$perm];
                if (isset($rows[$permId]) || $existingPermIds->has($permId)) {
                    continue;
                }
                $rows[$permId] = [
                    'role_id' => $roleId,
                    'permission_id' => $permId,
                ];
            }
            if ($rows !== []) {
                DB::table('permission_role')->insert(array_values($rows));
            }
        }
    }

    protected function humanize(string $permission): string
    {
        return Str::of($permission)
            ->replace('.', ' › ')
            ->replace('_', ' ')
            ->replace('-', ' ')
            ->title()
            ->toString();
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
