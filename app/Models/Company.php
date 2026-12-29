<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    protected $guarded = [];

    protected $casts = ['renews_at' => 'date'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Company::class, 'parent_agency_id');
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'parent_agency_id');
    }

    public function planLimits(): array
    {
        return config('talenthub.plans.'.$this->plan, config('talenthub.plans.starter'));
    }
}
