<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MatchScore extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['breakdown' => 'array', 'knockout_flags' => 'array', 'computed_at' => 'datetime', 'total' => 'float'];
}
