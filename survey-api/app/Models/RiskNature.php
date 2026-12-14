<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiskNature extends Model
{
    protected $table = 'risk_natures';

    protected $primaryKey = 'id';

    public function propertyRates()
    {
        return $this->hasMany(PropertyRate::class, 'risk_group', 'id');
    }
}
