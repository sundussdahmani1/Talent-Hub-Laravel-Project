<?php

namespace App\Models;

use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TalentList extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected $casts = ['last_nurtured_at' => 'datetime'];

    public function candidates(): BelongsToMany
    {
        return $this->belongsToMany(Candidate::class, 'candidate_talent_list');
    }
}
