<?php

namespace App\Models;

use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class MessageTemplate extends Model
{
    use BelongsToCompany;

    protected $guarded = [];
}
