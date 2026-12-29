<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentAttempt extends Model
{
    protected $guarded = [];

    protected $casts = [
        'answers' => 'array',
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
        'auto_score' => 'float',
        'manual_score' => 'float',
        'max_score' => 'float',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class)->withoutGlobalScopes();
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function totalScore(): float
    {
        return $this->auto_score + ($this->manual_score ?? 0);
    }
}
