<?php

namespace App\Services;

use App\Models\Application;
use App\Models\Company;
use App\Models\JobOffer;
use App\Models\User;
use App\Support\Tenant;

class Quota
{
    /** @return array<string,array{used:int,limit:?int,pct:?int}> */
    public static function usage(Company $company): array
    {
        $limits = $company->planLimits();

        $used = Tenant::bypass(fn () => [
            'offers' => JobOffer::where('company_id', $company->id)->whereIn('status', ['draft', 'pending_approval', 'published'])->count(),
            'users' => User::where('company_id', $company->id)->count(),
            'applications' => Application::where('company_id', $company->id)->where('created_at', '>=', now()->startOfMonth())->count(),
        ]);

        $out = [];
        foreach ($used as $key => $count) {
            $limit = $limits[$key];
            $out[$key] = ['used' => $count, 'limit' => $limit, 'pct' => $limit ? (int) min(100, round($count / $limit * 100)) : null];
        }

        return $out;
    }

    public static function allows(Company $company, string $what): bool
    {
        $u = self::usage($company)[$what];

        return $u['limit'] === null || $u['used'] < $u['limit'];
    }
}
