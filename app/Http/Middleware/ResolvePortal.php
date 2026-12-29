<?php

namespace App\Http\Middleware;

use App\Models\Application;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;

/** Portail candidat : le lien de suivi (jeton aléatoire de 48 caractères) donne accès à une seule candidature. */
class ResolvePortal
{
    public function handle(Request $request, Closure $next)
    {
        $application = Tenant::bypass(fn () => Application::where('tracking_token', (string) $request->route('token'))->first());
        abort_if(! $application, 404);

        Tenant::set($application->company_id);
        $company = $application->company;
        app()->instance('company', $company);
        view()->share('company', $company);
        $request->attributes->set('application', $application);

        return $next($request);
    }
}
