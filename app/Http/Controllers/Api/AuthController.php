<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiRefreshToken;
use App\Models\User;
use App\Services\Jwt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Authentification de l'API : jeton d'accès JWT de 15 minutes et jeton de renouvellement de 30 jours,
 * à usage unique (rotation). La réutilisation d'un jeton déjà consommé révoque toute la famille de jetons.
 */
class AuthController extends Controller
{
    private const ACCESS_TTL = 900;

    private const REFRESH_DAYS = 30;

    public function token(Request $request, Jwt $jwt)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);

        if (! Auth::validate(['email' => mb_strtolower($data['email']), 'password' => $data['password']])) {
            return response()->json(['error' => ['code' => 'invalid_credentials', 'message' => 'Identifiants incorrects.']], 401);
        }
        $user = User::where('email', mb_strtolower($data['email']))->first();
        abort_if(! $user->company_id, 403, 'Compte non rattaché à une entreprise.');

        return response()->json($this->issue($user, $jwt));
    }

    public function refresh(Request $request, Jwt $jwt)
    {
        $plain = $request->validate(['refresh_token' => 'required|string'])['refresh_token'];
        $row = ApiRefreshToken::where('token_hash', hash('sha256', $plain))->first();

        if (! $row) {
            return response()->json(['error' => ['code' => 'invalid_token', 'message' => 'Jeton de renouvellement inconnu.']], 401);
        }
        if ($row->revoked_at) {
            // Un jeton déjà utilisé qui revient : il a probablement été volé. On révoque tous les jetons de l'utilisateur.
            ApiRefreshToken::where('user_id', $row->user_id)->whereNull('revoked_at')->update(['revoked_at' => now()]);

            return response()->json(['error' => ['code' => 'token_reuse', 'message' => 'Jeton déjà utilisé, session révoquée.']], 401);
        }
        if ($row->expires_at->isPast()) {
            return response()->json(['error' => ['code' => 'expired_token', 'message' => 'Jeton de renouvellement expiré.']], 401);
        }

        $row->update(['revoked_at' => now()]);

        return response()->json($this->issue($row->user_id ? User::findOrFail($row->user_id) : abort(401), $jwt));
    }

    public function logout(Request $request)
    {
        $plain = $request->input('refresh_token');
        if ($plain) {
            ApiRefreshToken::where('token_hash', hash('sha256', $plain))->update(['revoked_at' => now()]);
        }

        return response()->json(['data' => ['revoked' => true]]);
    }

    private function issue(User $user, Jwt $jwt): array
    {
        $refresh = Str::random(64);
        ApiRefreshToken::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $refresh),
            'expires_at' => now()->addDays(self::REFRESH_DAYS),
            'created_at' => now(),
        ]);

        return [
            'token_type' => 'Bearer',
            'access_token' => $jwt->encode(['sub' => $user->id, 'cid' => $user->company_id], self::ACCESS_TTL),
            'expires_in' => self::ACCESS_TTL,
            'refresh_token' => $refresh,
        ];
    }
}
