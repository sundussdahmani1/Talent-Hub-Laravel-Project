<?php

namespace App\Models;

use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Candidate extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected $hidden = ['portal_token'];

    protected $casts = [
        'skills' => 'array',
        'languages' => 'array',
        'tags' => 'array',
        'consent_at' => 'datetime',
        'anonymized_at' => 'datetime',
        'retention_until' => 'date',
        'available_from' => 'date',
        'years_experience' => 'float',
    ];

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function scopeVisible(Builder $q): Builder
    {
        return $q->whereNull('merged_into_id');
    }
}
