<?php

namespace App\Models;

use App\Services\JobTitleNormalizer;
use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobOffer extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected static function booted(): void
    {
        static::saving(function (JobOffer $offer) {
            if ($offer->isDirty('title') || blank($offer->normalized_title)) {
                $offer->normalized_title = app(JobTitleNormalizer::class)->normalize($offer->title);
            }
        });
    }

    protected $casts = [
        'skills' => 'array',
        'screening_questions' => 'array',
        'remote' => 'boolean',
        'closes_at' => 'date',
        'published_at' => 'datetime',
        'approval_requested_at' => 'datetime',
    ];

    public function criteria(): HasMany
    {
        return $this->hasMany(Criterion::class);
    }

    public function stages(): HasMany
    {
        return $this->hasMany(PipelineStage::class)->orderBy('position');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published')
            ->where(fn ($w) => $w->whereNull('closes_at')->orWhere('closes_at', '>=', now()->toDateString()));
    }
}
