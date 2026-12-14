<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PoliceReport extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'claim_id',
        'police_station_name',
        'report_no',
        'report_date',
        'police_officer_name',
        'remarks',
    ];

    protected $casts = [
        'report_date' => 'date',
    ];

    public function claim()
    {
        return $this->belongsTo(Claim::class);
    }
}
