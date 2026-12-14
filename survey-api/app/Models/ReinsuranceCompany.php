<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReinsuranceCompany extends Model
{
    use SoftDeletes;

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function localLevel()
    {
        return $this->belongsTo(Municipality::class, 'local_level_id');
    }

    protected $fillable = [
        'party_type',
        'company_type',
        'company_origin',
        'company_name',
        'province_id',
        'district_id',
        'local_level_id',
        'ward_no',
        'tole',
        'house_no',
        'latitude',
        'longitude',
        'location_name',
        'temporary_province_id',
        'temporary_district_id',
        'temporary_local_level_id',
        'temporary_ward_no',
        'temporary_tole',
        'temporary_house_no',
        'temporary_latitude',
        'temporary_longitude',
        'temporary_location_name',
        'vat_pan_registration_number',
        'phone_number',
        'email',
        'rating',
        'account_code',
        'bank_account_details',
        'foreign_country',
        'foreign_city',
        'foreign_full_address',
        'foreign_registration_number',
        'foreign_phone_number',
        'foreign_email',
        'foreign_account_code',
        'foreign_bank_account_details',
        'created_by',
        'updated_by',
    ];
}
