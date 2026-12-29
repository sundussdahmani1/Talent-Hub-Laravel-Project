<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

final class Audit
{
    public static function log(string $action, ?Model $resource = null, array $meta = [], ?int $companyId = null): void
    {
        $user = auth()->user();

        AuditLog::withoutGlobalScopes()->create([
            'company_id' => $companyId ?? Tenant::id() ?? $user?->company_id,
            'user_id' => $user?->id,
            'action' => $action,
            'resource_type' => $resource ? class_basename($resource) : null,
            'resource_id' => $resource?->getKey(),
            'meta' => $meta ?: null,
            'ip' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
