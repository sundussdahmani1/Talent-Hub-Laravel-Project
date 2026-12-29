<?php

namespace App\Models;

use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class MergeLog extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected $casts = ['moved_application_ids' => 'array', 'snapshot' => 'array', 'undone_at' => 'datetime'];
}
