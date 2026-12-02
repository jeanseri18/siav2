<?php

namespace App\Support;

use App\Models\Permission;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Construit l'arbre permissions : Module métier → Page → Actions (libellés FR).
 */
class PermissionTreeBuilder
{
    /**
     * Segments considérés comme « action » (niveau 3).
     */
    protected static array $actionSegments = [
        'index', 'show', 'create', 'store', 'edit', 'update', 'destroy', 'delete',
        'export', 'pdf', 'print', 'search', 'generate', 'upload', 'upload-image',
        'cancel', 'confirm', 'approve', 'approuver', 'reject', 'valider', 'toggle',
        'get', 'report', 'change', 'duplicate', 'view', 'all', 'rows', 'lines',
        'indexuntil',
    ];

    public static function build(?Collection $permissions = null): array
    {
        $permissions ??= Permission::orderBy('groupe')->orderBy('name')->get();
        $modulesConfig = config('permission_modules', []);

        $groupeToModule = [];
        foreach ($modulesConfig as $moduleKey => $module) {
            foreach ($module['groupes'] ?? [] as $groupe) {
                $groupeToModule[$groupe] = $moduleKey;
            }
        }

        $tree = [];
        foreach ($modulesConfig as $moduleKey => $module) {
            $tree[$moduleKey] = [
                'key' => $moduleKey,
                'label' => $module['label'],
                'color' => $module['color'] ?? '#64748b',
                'icon' => $module['icon'] ?? 'fa-folder',
                'resources' => [],
                'count' => 0,
            ];
        }

        foreach ($permissions as $permission) {
            $groupe = $permission->groupe ?: Str::before($permission->name, '.') ?: 'divers';
            $moduleKey = $groupeToModule[$groupe] ?? 'autres';

            if (! isset($tree[$moduleKey])) {
                $moduleKey = 'autres';
            }

            [$resourceKey, $resourceLabel, $actionLabel] = self::splitPermission($permission);

            if (! isset($tree[$moduleKey]['resources'][$resourceKey])) {
                $tree[$moduleKey]['resources'][$resourceKey] = [
                    'key' => $resourceKey,
                    'label' => $resourceLabel,
                    'actions' => [],
                ];
            }

            $tree[$moduleKey]['resources'][$resourceKey]['actions'][] = [
                'id' => $permission->id,
                'name' => $permission->name,
                'label' => $actionLabel,
            ];
            $tree[$moduleKey]['count']++;
        }

        // Trier ressources et actions, retirer modules vides
        foreach ($tree as $key => &$module) {
            uasort($module['resources'], static fn ($a, $b) => strcasecmp($a['label'], $b['label']));
            foreach ($module['resources'] as &$resource) {
                usort($resource['actions'], static fn ($a, $b) => strcasecmp($a['label'], $b['label']));
            }
            unset($resource);
            if ($module['count'] === 0 && $key !== 'autres') {
                // garder structure vide ok — on filtrera à l'affichage
            }
        }
        unset($module);

        return array_values(array_filter($tree, static fn ($m) => $m['count'] > 0));
    }

    /**
     * @return array{0:string,1:string,2:string} resourceKey, resourceLabel, actionLabel
     */
    protected static function splitPermission(Permission $permission): array
    {
        $parts = explode('.', $permission->name);
        $dict = Permission::frenchDictionary();

        // ui.menu.* / ui.card.* → onglet « Menus & cards » lisible pour l'admin
        if (($parts[0] ?? '') === 'ui') {
            return self::splitUiPermission($parts, $dict, $permission);
        }

        if (count($parts) === 1) {
            return [
                $parts[0],
                Permission::makeFrenchGroupe($parts[0]),
                $permission->libelle,
            ];
        }

        $last = $parts[count($parts) - 1];
        $isAction = in_array($last, self::$actionSegments, true)
            || preg_match('/^(get|store|update|delete|export|print|approve|approuver)/i', $last);

        // Cas spéciaux caisse.* (souvent 2 segments dont le 2e est l'action métier)
        if (count($parts) === 2) {
            $resourceKey = $parts[0];
            $resourceLabel = Permission::makeFrenchGroupe($parts[0]);
            $actionLabel = $dict[$parts[1]]
                ?? Permission::makeFrenchLabel($parts[1]);

            // Métier déboursé : Créer = Générer
            if ($parts[1] === 'create' && preg_match('/^debourse-(chantier|sec)$/', $parts[0])) {
                $actionLabel = 'Générer';
            }

            // Si le 2e n'est pas une « mini-action », le libellé complet reste l'action
            if (! $isAction && ! isset($dict[$parts[1]])) {
                $actionLabel = $permission->libelle;
                // Eviter "Clients › Clients › ..." : utiliser seulement la partie action du libellé
                if (str_contains($actionLabel, ' › ')) {
                    $actionLabel = Str::afterLast($actionLabel, ' › ');
                }
            }

            return [$resourceKey, $resourceLabel, $actionLabel];
        }

        // 3+ segments : ressource = tout sauf le dernier si action, sinon tout sauf premier
        if ($isAction || isset($dict[$last])) {
            $resourceParts = array_slice($parts, 0, -1);
            $actionLabel = $dict[$last] ?? Permission::makeFrenchLabel($last);
            // contrats.debourse-*.store → Générer (même sens métier que Créer)
            if (in_array($last, ['create', 'store'], true)
                && preg_match('/debourse-(chantier|sec)/', $permission->name)) {
                $actionLabel = 'Générer';
            }
        } else {
            $resourceParts = array_slice($parts, 0, 2);
            $actionLabel = $permission->libelle;
            if (str_contains($actionLabel, ' › ')) {
                $bits = explode(' › ', $actionLabel);
                $actionLabel = end($bits) ?: $actionLabel;
            }
        }

        $resourceKey = implode('.', $resourceParts);
        $resourceLabel = collect($resourceParts)
            ->map(fn ($p) => $dict[$p] ?? Str::ucfirst(str_replace(['_', '-'], ' ', $p)))
            ->implode(' › ');

        return [$resourceKey, $resourceLabel, $actionLabel];
    }

    /**
     * ui.menu.stock → Menus (navbar) / Stock
     * ui.card.projets.liste → Cards › Projets / Liste
     *
     * @param  list<string>  $parts
     * @param  array<string, string>  $dict
     * @return array{0:string,1:string,2:string}
     */
    protected static function splitUiPermission(array $parts, array $dict, Permission $permission): array
    {
        $labelOf = static function (string $key) use ($dict): string {
            return $dict[$key] ?? Str::ucfirst(str_replace(['_', '-'], ' ', $key));
        };

        $kind = $parts[1] ?? '';

        if ($kind === 'menu') {
            $item = $parts[2] ?? 'autre';

            return [
                'ui.menu',
                'Menus (barre du haut)',
                $labelOf($item),
            ];
        }

        if ($kind === 'card') {
            $section = $parts[2] ?? 'autre';
            $card = $parts[3] ?? 'voir';

            return [
                'ui.card.'.$section,
                'Cards › '.$labelOf($section),
                $labelOf($card),
            ];
        }

        return [
            'ui',
            'Affichage',
            $permission->libelle,
        ];
    }
}
