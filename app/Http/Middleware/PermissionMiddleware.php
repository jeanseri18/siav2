<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PermissionMiddleware
{
    /**
     * Vérifie une ou plusieurs permissions (OU logique).
     * Sans argument : utilise le nom de la route courante.
     *
     * @param  string  ...$permissions
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next, ...$permissions)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        if ($user->role === 'admin') {
            return $next($request);
        }

        if ($permissions === []) {
            $routeName = $request->route()?->getName();
            if (! $routeName) {
                abort(403, 'Accès refusé.');
            }
            $permissions = [$routeName];
        }

        foreach ($permissions as $permission) {
            if ($user->hasPermission($permission)) {
                return $next($request);
            }
        }

        abort(403, 'Accès refusé. Vous n\'avez pas les permissions nécessaires pour effectuer cette action.');
    }
}
