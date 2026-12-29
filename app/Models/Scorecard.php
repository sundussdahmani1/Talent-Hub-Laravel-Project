<?php

namespace App\Models;

use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class Scorecard extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected $casts = ['criteria' => 'array'];
}
