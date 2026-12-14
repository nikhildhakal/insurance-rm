<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TreatyType extends Model
{
    protected $fillable = ['name', 'sequence', 'created_by', 'updated_by'];
}
