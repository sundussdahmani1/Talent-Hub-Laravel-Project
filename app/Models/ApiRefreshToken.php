<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiRefreshToken extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['expires_at' => 'datetime', 'revoked_at' => 'datetime', 'created_at' => 'datetime'];
}
