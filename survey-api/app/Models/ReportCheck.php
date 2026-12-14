<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportCheck extends Model
{
    use HasFactory;

    protected $fillable = [
        'claim_id',
        'manual_checks',
        'manual_inputs',
        'automated_snapshot',
    ];

    protected $casts = [
        'manual_checks' => 'array',
        'manual_inputs' => 'array',
        'automated_snapshot' => 'array',
    ];
}

