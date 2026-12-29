<?php

namespace App\Http\Middleware;

use App\Models\Candidate;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;

class ResolveCandidatePortal
{
    public function handle(Request $request, Closure $next)
    {
        $candidate = Tenant::bypass(fn () => Candidate::where('portal_token', (string) $request->route('token'))
            ->whereNull('anonymized_at')->whereNull('merged_into_id')->first());
        abort_if(! $candidate, 404);

        Tenant::set($candidate->company_id);
        $company = $candidate->company;
        abort_if(! $company, 404);
        app()->instance('company', $company);
        view()->share('company', $company);
        $request->attributes->set('candidate', $candidate);

        return $next($request);
    }
}
