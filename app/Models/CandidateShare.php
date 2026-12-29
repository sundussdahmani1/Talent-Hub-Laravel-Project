<?php

namespace App\Models;

use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidateShare extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected $casts = ['consented_at' => 'datetime', 'declined_at' => 'datetime'];

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'to_company_id');
    }
}
