<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Support\Audit;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;

/** Fixe l'entreprise courante pour l'espace recruteur. Tout accès aux données passe ensuite par TenantScope. */
class ResolveTenant
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->role === 'service_admin') {
            $supportId = session('support_company_id');
            $company = $supportId ? Company::find($supportId) : null;
            if (! $company) {
                Tenant::set(null);

                return $next($request);
            }

            // Accès support : lecture seule dans l'espace d'une entreprise, chaque page consultée est tracée.
            Tenant::set($company->id);
            app()->instance('company', $company);
            view()->share('company', $company);
            view()->share('supportMode', true);
            Audit::log('support.view', null, ['path' => $request->path(), 'reason' => session('support_reason')], $company->id);

            return $next($request);
        }

        $companyId = $user->company_id;

        // Un cabinet peut travailler dans l'espace d'un de ses clients, jamais dans celui d'un tiers.
        if ($user->company?->type === 'agency' && ($active = session('active_company_id')) && (int) $active !== (int) $companyId) {
            $isClient = Company::where('id', $active)->where('parent_agency_id', $user->company_id)->exists();
            $companyId = $isClient ? (int) $active : $companyId;
        }

        $company = Company::find($companyId);
        abort_if(! $company || $company->status !== 'active', 403, __('Cet espace est suspendu ou introuvable.'));

        Tenant::set($company->id);
        app()->instance('company', $company);
        view()->share('company', $company);

        return $next($request);
    }
}
