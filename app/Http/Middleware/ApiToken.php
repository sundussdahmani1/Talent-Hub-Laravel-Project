<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Jwt;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ApiToken
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();
        $user = null;
        if ($token && substr_count($token, '.') === 2) {
            $claims = app(Jwt::class)->decode($token);
            $user = $claims ? User::find($claims['sub'] ?? 0) : null;
        } elseif ($token) {
            $user = User::where('api_token_hash', hash('sha256', $token))->first();
        }

        $legacyExpired = $token && substr_count($token, '.') !== 2 && $user && $user->api_token_expires_at && $user->api_token_expires_at->isPast();
        if (! $user || ! $user->company_id || $legacyExpired) {
            return response()->json(['error' => ['code' => 'unauthenticated', 'message' => 'Jeton absent, invalide ou expiré.']], 401);
        }

        $company = $user->company;
        if ($company->status !== 'active') {
            return response()->json(['error' => ['code' => 'suspended', 'message' => 'Espace suspendu.']], 403);
        }

        Auth::setUser($user);
        Tenant::set($company->id);
        app()->instance('company', $company);

        return $next($request);
    }
}
