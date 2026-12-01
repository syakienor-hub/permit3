<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PermitSequence extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'site_code',
        'year',
        'last_number',
    ];

    protected $casts = [
        'year'        => 'integer',
        'last_number' => 'integer',
    ];
}
