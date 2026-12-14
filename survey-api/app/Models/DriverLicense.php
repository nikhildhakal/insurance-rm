<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DriverLicense extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'claim_id',
        'type',
        'name',
        'license_no',
        'category',
        'date_of_issue',
        'validity',
        'issued_by',
        'remarks',
    ];

    protected $casts = [
        'date_of_issue' => 'date',
        'validity' => 'date',
    ];

    public function claim()
    {
        return $this->belongsTo(Claim::class);
    }
}
