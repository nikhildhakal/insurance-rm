<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientFamilyDetail extends Model
{
    protected $fillable = [
        'client_id',
        'fathers_name',
        'fathers_citizenship_no',
        'father_citz_district_id',
        'grandfathers_name',
        'grandfathers_citizenship_no',
        'grandfather_citz_district_id',
        'mothers_name',
        'mother_citizen_no',
        'mother_citz_district_id',
        'spouse_name',
        'spouse_citizen_no',
        'spouse_citz_district_id',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function fatherCitzDistrict()
    {
        return $this->belongsTo(District::class, 'father_citz_district_id');
    }
    public function grandfatherCitzDistrict()
    {
        return $this->belongsTo(District::class, 'grandfather_citz_district_id');
    }
    public function spouseCitzDistrict()
    {
        return $this->belongsTo(District::class, 'spouse_citz_district_id');
    }

    // Polymorphic addresses (father/grandfather/spouse), filtered by context
    public function addresses()
    {
        return $this->morphMany(ClientAddress::class, 'addressable');
    }
}
