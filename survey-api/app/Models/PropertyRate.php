<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PropertyRate extends Model
{
    protected $table = 'property_rates';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'risk_group',
        'risk_signal_number',
        'property_detail',
        'property_detail_nepali',
        'premium_rate',
    ];

    public function riskNature()
    {
        return $this->belongsTo(RiskNature::class, 'risk_group', 'id');
    }
}
