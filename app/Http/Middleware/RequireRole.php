<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequireRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();

        // Accès support : l'administrateur du service peut seulement lire, jamais modifier, dans l'espace ouvert.
        if ($user && $user->role === 'service_admin' && session('support_company_id') && ! in_array('service_admin', $roles, true)) {
            abort_unless($request->isMethodSafe(), 403, __('Le mode support est en lecture seule.'));

            return $next($request);
        }

        abort_unless($user && $user->hasRole(...$roles), 403, __('Vous n\'avez pas les droits pour cette action.'));

        return $next($request);
    }
}
