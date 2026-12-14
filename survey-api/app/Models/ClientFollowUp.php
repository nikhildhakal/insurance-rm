<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientFollowUp extends Model
{
    protected $fillable = [
        'title',
        'message',
        'duration'
    ];
}
