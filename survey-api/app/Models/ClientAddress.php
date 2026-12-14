<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientAddress extends Model
{
    protected $fillable = [
        'addressable_id', 'addressable_type', 'context',
        'province_id', 'district_id', 'local_level_id', 'ward_no', 'tole',
    ];

    public function addressable()
    {
        return $this->morphTo();
    }

    public function province() { return $this->belongsTo(LookupValue::class, 'province_id'); }
    public function district() { return $this->belongsTo(District::class, 'district_id'); }
    public function localLevel() { return $this->belongsTo(Municipality::class, 'local_level_id'); }
}
