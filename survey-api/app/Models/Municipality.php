<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Municipality extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'nepali_name', 'type', 'type_np', 'district_id', 'province'];
}
