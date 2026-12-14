<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class StatusReport extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'claim_id',
        'title',
        'report_date',
        'remarks',
        'photos',
    ];

    protected $casts = [
        'report_date' => 'date',
        'photos' => 'array',
    ];

    public function client()
    {
        return $this->belongsTo(Claim::class, 'claim_id');
    }
}
