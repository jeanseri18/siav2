<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    /**
     * @param  string  ...$roles
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next, ...$roles)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        if ($user->role === 'admin') {
            return $next($request);
        }

        $userRole = User::normalizeRoleKey($user->role);
        $allowed = array_map(
            static fn (string $role) => User::normalizeRoleKey($role),
            $roles
        );

        if (! in_array($userRole, $allowed, true) && ! in_array($user->role, $roles, true)) {
            abort(403, 'Accès refusé. Vous n\'avez pas les permissions nécessaires pour effectuer cette action.');
        }

        return $next($request);
    }
}
