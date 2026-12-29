<?php

namespace App\Models;

use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected $casts = ['sent_at' => 'datetime'];
}
