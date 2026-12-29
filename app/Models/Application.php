<?php

namespace App\Models;

use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Application extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected $casts = [
        'answers' => 'array',
        'knockout_flagged' => 'boolean',
        'applied_at' => 'datetime',
        'stage_entered_at' => 'datetime',
        'hired_at' => 'datetime',
        'closed_at' => 'datetime',
        'offer_sent_at' => 'datetime',
        'offer_signed_at' => 'datetime',
        'score' => 'float',
    ];

    public function offer(): BelongsTo
    {
        return $this->belongsTo(JobOffer::class, 'job_offer_id');
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(PipelineStage::class, 'stage_id');
    }

    public function transitions(): HasMany
    {
        return $this->hasMany(ApplicationTransition::class)->orderBy('id');
    }

    public function matchScore(): HasOne
    {
        return $this->hasOne(MatchScore::class)->latestOfMany('id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class)->latest();
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    public function interviews(): HasMany
    {
        return $this->hasMany(Interview::class)->latest();
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(AssessmentAttempt::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->latest();
    }

    /** Score affiché : score calculé plus la correction du recruteur, borné entre 0 et 100. */
    public function finalScore(): ?float
    {
        return $this->score === null ? null : max(0, min(100, $this->score + $this->score_adjust));
    }
}
