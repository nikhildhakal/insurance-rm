<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class IncidentDetail extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'claim_id',
        'date_of_instruction',
        'contact_person',
        'phone_number',
        'date_of_incident',
        'place_of_incident',
        'reason_of_loss',
        'other_reason',
        'survey_place',
        'remarks',
    ];

    protected $casts = [
        'date_of_instruction' => 'date',
        'date_of_incident' => 'date',
    ];

    public function claim()
    {
        return $this->belongsTo(Claim::class);
    }
}
