<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MarineRate extends Model
{
    use HasFactory;

    protected $fillable = [
        'item_name',
        'all_risk',
        'basic',
        'minimum'
    ];
}
