<?php

namespace App\Models;

use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class Assessment extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected $casts = ['questions' => 'array'];
}
