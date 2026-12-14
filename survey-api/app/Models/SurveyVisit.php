<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SurveyVisit extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'claim_id',
        'type',
        'place_of_survey',
        'date_of_survey',
        'from_time',
        'to_time',
        'remarks',
    ];

    protected $casts = [
        'date_of_survey' => 'date',
    ];

    public function claim()
    {
        return $this->belongsTo(Claim::class);
    }

}
