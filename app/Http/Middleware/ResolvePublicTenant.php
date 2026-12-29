<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;

/** Site carrière : l'entreprise vient de l'adresse (/c/{slug}), jamais d'un paramètre modifiable par le visiteur. */
class ResolvePublicTenant
{
    public function handle(Request $request, Closure $next)
    {
        $company = Company::where('slug', $request->route('slug'))->where('status', 'active')->first();
        abort_if(! $company, 404);

        Tenant::set($company->id);
        app()->instance('company', $company);
        view()->share('company', $company);

        return $next($request);
    }
}
