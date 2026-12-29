<?php

namespace App\Models;

use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected $casts = ['period_start' => 'date', 'period_end' => 'date', 'issued_at' => 'datetime', 'paid_at' => 'datetime'];
}
