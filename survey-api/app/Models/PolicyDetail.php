<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PolicyDetail extends Model
{
    use HasFactory, SoftDeletes;

    // Keep the model and relationship names stable after the physical table rename.
    protected $table = 'claim_policy_details';

    protected $fillable = [
        'claim_id',
        'policy_id',
        'district_id',
        'policy_no',
        'vehicle_number',
        'policy_excess_mandatory_val',
        'policy_excess_optional',
        'risk_covered',
        'period_cover_start',
        'period_cover_end',
        'sum_insured',
        'type_of_policy',
        'date_of_incident',
        'remarks',
    ];

    protected $casts = [
        'period_cover_start' => 'date',
        'period_cover_end' => 'date',
        'date_of_incident' => 'date',
        'sum_insured' => 'string',
    ];

    public function claim()
    {
        return $this->belongsTo(Claim::class);
    }

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function claims()
    {
        return $this->hasMany(Claim::class);
    }
}
