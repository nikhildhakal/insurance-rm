<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExecutiveSummary extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'claim_id',
        'remarks',
    ];

    public function claim()
    {
        return $this->belongsTo(Claim::class);
    }
}
