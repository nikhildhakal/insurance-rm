<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EndorsementNumber extends Model
{
    protected $fillable = ['code', 'name'];

    protected $casts = [
        'code' => 'integer',
    ];
}
