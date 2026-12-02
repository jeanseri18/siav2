<?php

namespace App\Support;

use App\Models\User;

/**
 * Affichage menus / cards : permission UI dédiée OU repli métier (évite le full access).
 */
final class UiAccess
{
    public static function can(?User $user, string $gate): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->roleKey() === 'admin') {
            return true;
        }

        // Les clés du fichier sont des chaînes avec des points (ex. card.projets.liste).
        // Ne pas utiliser config('ui_access.'.$gate) : Laravel interprète les points
        // comme une imbrication et renvoie toujours null.
        $def = (config('ui_access') ?? [])[$gate] ?? null;
        if (! is_array($def)) {
            return false;
        }

        // Option « Menus & cards » : la case ui.* est la source de vérité.
        // Plus de repli métier automatique (sinon décocher une case n'avait aucun effet).
        $ui = $def['ui'] ?? null;
        if (is_string($ui) && $ui !== '') {
            return $user->hasPermission($ui);
        }

        foreach ((array) ($def['any'] ?? []) as $permission) {
            if (is_string($permission) && $permission !== '' && $user->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    public static function allUiPermissionNames(): array
    {
        $names = [];
        foreach ((array) config('ui_access', []) as $def) {
            if (! is_array($def)) {
                continue;
            }
            $ui = $def['ui'] ?? null;
            if (is_string($ui) && $ui !== '') {
                $names[$ui] = true;
            }
        }

        $list = array_keys($names);
        sort($list);

        return $list;
    }
}
