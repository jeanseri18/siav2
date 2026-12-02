<?php

namespace App\Support;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Complète le catalogue des permissions (cases visibles dans les rôles)
 * et rattache une fois les droits prévus pour chaque rôle.
 */
class PermissionCatalog
{
    public static function sync(): void
    {
        try {
            if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles') || ! Schema::hasTable('permission_role')) {
                return;
            }
        } catch (\Throwable $e) {
            return;
        }

        $ids = self::insertMissing();

        // Semis initial UNIQUEMENT : ne plus ré-attacher Config/roles à chaque requête,
        // sinon « Enregistrer les permissions » est annulé au chargement suivant
        // (tout se re-coche, surtout Menus & cards via les fallbacks UI).
        $roleSeedFlag = storage_path('app/permission_role_seed_v1.flag');
        if (! is_file($roleSeedFlag)) {
            $alreadyLinked = DB::table('permission_role')->exists();
            if (! $alreadyLinked) {
                self::attachConfiguredRoles();
            }
            @file_put_contents($roleSeedFlag, now()->toDateTimeString());
        } elseif ($ids !== []) {
            self::attachNewIdsFromConfig($ids);
            $adminId = DB::table('roles')->where('name', 'admin')->value('id');
            if ($adminId) {
                self::attachIds($adminId, array_values($ids));
            }
        }

        $flag = storage_path('app/permission_matrix_v1.flag');
        if (! is_file($flag)) {
            self::attachNamesToRoles(self::prestationMenu(), ['dg', 'raf']);
            @file_put_contents($flag, now()->toDateTimeString());
        }

        // Semis ui.* une seule fois (sinon chaque boot re-coche tous les menus/cards
        // dès qu'un droit métier « any » est présent).
        $uiFlag = storage_path('app/permission_ui_fallback_v1.flag');
        if (! is_file($uiFlag)) {
            $hasUiGrant = DB::table('permission_role')
                ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
                ->where('permissions.name', 'like', 'ui.%')
                ->exists();
            if (! $hasUiGrant) {
                self::grantUiPermissionsFromFallbacks();
            }
            @file_put_contents($uiFlag, now()->toDateTimeString());
        }
    }

    /**
     * Si un rôle a déjà un droit métier d'une porte UI, lui rattacher aussi la case ui.*.
     */
    protected static function grantUiPermissionsFromFallbacks(): void
    {
        $permissionIds = DB::table('permissions')->pluck('id', 'name')->all();

        foreach (self::roleKeys() as $roleKey) {
            if ($roleKey === 'admin') {
                continue;
            }
            $roleId = DB::table('roles')->where('name', $roleKey)->value('id');
            if (! $roleId) {
                continue;
            }

            $rolePermNames = DB::table('permission_role')
                ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
                ->where('permission_role.role_id', $roleId)
                ->pluck('permissions.name')
                ->all();
            $rolePermSet = array_fill_keys($rolePermNames, true);

            $uiToGrant = [];
            foreach ((array) config('ui_access', []) as $def) {
                if (! is_array($def)) {
                    continue;
                }
                $ui = $def['ui'] ?? null;
                if (! is_string($ui) || $ui === '' || isset($rolePermSet[$ui])) {
                    continue;
                }
                foreach ((array) ($def['any'] ?? []) as $fallback) {
                    if (is_string($fallback) && isset($rolePermSet[$fallback])) {
                        $uiToGrant[] = $ui;
                        break;
                    }
                    // Alias cotations / index↔show
                    foreach (User::permissionAliases((string) $fallback) as $alias) {
                        if (isset($rolePermSet[$alias])) {
                            $uiToGrant[] = $ui;
                            break 2;
                        }
                    }
                }
            }

            self::attachIds($roleId, self::idsFor($uiToGrant, $permissionIds));
        }
    }

    /**
     * @return array<string, int> name => id des permissions nouvellement créées
     */
    protected static function insertMissing(): array
    {
        $existing = DB::table('permissions')->pluck('id', 'name')->all();
        $now = now();
        $created = [];

        foreach (self::catalogue() as $name) {
            if (isset($existing[$name])) {
                continue;
            }
            $id = DB::table('permissions')->insertGetId([
                'name' => $name,
                'label' => Permission::makeFrenchLabel($name),
                'groupe' => Str::before($name, '.') ?: 'divers',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $existing[$name] = $id;
            $created[$name] = $id;
        }

        return $created;
    }

    protected static function attachConfiguredRoles(): void
    {
        $permissionIds = DB::table('permissions')->pluck('id', 'name')->all();
        $allIds = array_values($permissionIds);

        foreach (self::roleKeys() as $roleKey) {
            $roleId = DB::table('roles')->where('name', $roleKey)->value('id');
            if (! $roleId) {
                continue;
            }

            $names = $roleKey === 'admin'
                ? array_keys($permissionIds)
                : \App\Models\User::flattenPermissionList((array) config("permissions.{$roleKey}", []));

            self::attachIds($roleId, self::idsFor($names, $permissionIds));
        }

        // L'administrateur voit toutes les cases, y compris celles ajoutées après la config.
        $adminId = DB::table('roles')->where('name', 'admin')->value('id');
        if ($adminId) {
            self::attachIds($adminId, $allIds);
        }
    }

    /**
     * @param  array<string, int>  $created name => id
     */
    protected static function attachNewIdsFromConfig(array $created): void
    {
        foreach (self::roleKeys() as $roleKey) {
            $roleId = DB::table('roles')->where('name', $roleKey)->value('id');
            if (! $roleId) {
                continue;
            }
            $names = $roleKey === 'admin'
                ? array_keys($created)
                : array_values(array_intersect(array_keys($created), array_filter((array) config("permissions.{$roleKey}", []), 'is_string')));
            $ids = [];
            foreach ($names as $name) {
                if (isset($created[$name])) {
                    $ids[] = $created[$name];
                }
            }
            self::attachIds($roleId, $ids);
        }
    }

    /**
     * @param  list<string>  $names
     * @param  list<string>  $roleKeys
     */
    protected static function attachNamesToRoles(array $names, array $roleKeys): void
    {
        $permissionIds = DB::table('permissions')->pluck('id', 'name')->all();
        $ids = self::idsFor($names, $permissionIds);
        foreach ($roleKeys as $roleKey) {
            $roleId = DB::table('roles')->where('name', $roleKey)->value('id');
            if ($roleId) {
                self::attachIds($roleId, $ids);
            }
        }
    }

    /**
     * @param  list<string>  $names
     * @param  array<string, int>  $permissionIds
     * @return list<int>
     */
    protected static function idsFor(array $names, array $permissionIds): array
    {
        $ids = [];
        foreach ($names as $name) {
            if (isset($permissionIds[$name])) {
                $ids[$permissionIds[$name]] = $permissionIds[$name];
            }
        }

        return array_values($ids);
    }

    /**
     * @param  list<int>  $permissionIds
     */
    protected static function attachIds(int $roleId, array $permissionIds): void
    {
        if ($permissionIds === []) {
            return;
        }

        $already = DB::table('permission_role')
            ->where('role_id', $roleId)
            ->pluck('permission_id')
            ->flip();

        $rows = [];
        foreach ($permissionIds as $permissionId) {
            if ($already->has($permissionId)) {
                continue;
            }
            $rows[] = [
                'role_id' => $roleId,
                'permission_id' => $permissionId,
            ];
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('permission_role')->insert($chunk);
        }
    }

    /**
     * @return list<string>
     */
    protected static function catalogue(): array
    {
        $names = [];
        foreach ((array) config('permissions') as $list) {
            if (! is_array($list)) {
                continue;
            }
            foreach ($list as $perm) {
                if (is_string($perm) && $perm !== '') {
                    $names[$perm] = true;
                }
            }
        }
        foreach (self::extra() as $perm) {
            $names[$perm] = true;
        }

        $list = array_keys($names);
        sort($list);

        return $list;
    }

    /**
     * Droits utilisés dans les écrans mais absents des fichiers de rôle.
     *
     * @return list<string>
     */
    protected static function extra(): array
    {
        return array_merge(self::prestationMenu(), UiAccess::allUiPermissionNames(), [
            'bon-commandes.index',
            'bon-commandes.destroy',
            'bon-commandes.confirm',
            'bon-commandes.valider-dg',
            'demande-achats.index',
            'demande-achats.store',
            'demande-achats.update',
            'demande-achats.approuver',
            'demande-achats.valider-dg',
            'demande-approvisionnements.index',
            'demande-approvisionnements.approuver',
            'demande-approvisionnements.valider-dg',
            'demande-cotations.index',
            'demande-cotations.create',
            'demande-cotations.edit',
            'demande-cotations.terminate',
            'demande-cotations.valider-dg',
            'receptions.index',
            'communes.destroy',
            'config-global.destroy',
            'contrats.benefice.show',
            'contrats.debourse-sec.parent.show',
            'contrats.frais-generaux.store',
            'demande-achats.approve',
            'demande-achats.store',
            'demande-approvisionnements.rejeter',
            'demande-cotasion.destroy',
            'demande-cotasion.terminate',
            'demande-cotations.create',
            'demande-cotations.edit',
            'demandes-ravitaillement.index',
            'demandes-ravitaillement.store',
            'devis.destroy',
            'documents.index',
            'employes.destroy',
            'facture.edit',
            'import.create',
            'modes_de_paiement.destroy',
            'monnaies.destroy',
            'pays.destroy',
            'planning.index',
            'planning.valider',
            'rapports.index',
            'receptions.index',
            'references.destroy',
            'secteurs.destroy',
            'stock.destroy',
            'taches.debug',
            'transferts.index',
            'caisse.depense.approuver',
            'caisse.depense.create',
            'categories.update',
            'contrats.update-statut',
            // Rôles & permissions (délégables, plus hardcodé admin-only)
            'roles.index',
            'roles.create',
            'roles.store',
            'roles.show',
            'roles.edit',
            'roles.update',
            'roles.destroy',
            'roles.permissions.sync',
            'permissions.index',
            'permissions.store',
            'permissions.destroy',
            'users.permissions.edit',
            'users.permissions.update',
        ]);
    }

    /**
     * Actions du menu Prestations (onglet Artisan).
     *
     * @return list<string>
     */
    public static function prestationMenu(): array
    {
        return [
            'prestations.index',
            'prestations.show',
            'prestations.create',
            'prestations.store',
            'prestations.edit',
            'prestations.update',
            'prestations.terminer',
            'prestations.destroy',
            'prestations.affecte',
            'prestations.affecter-artisan',
            'prestations.remplacer',
            'prestations.remplacer-artisan',
            'prestations.generate',
            'prestations.document',
            'prestations.lignes',
            'prestations.voirDetail',
            'prestations.voirLignes',
            'prestations.storeLignes',
            'prestations.details',
        ];
    }

    /**
     * @return list<string>
     */
    protected static function roleKeys(): array
    {
        return [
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
    }
}
