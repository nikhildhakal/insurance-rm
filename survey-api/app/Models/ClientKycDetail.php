<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientKycDetail extends Model
{
    protected $fillable = [
        'client_id',
        'kyc_no',
        'customer_type_id',
        'honour_id',
        'name_en',
        'name_np',
        'id_type_id',
        'citizenship_no',
        'passport_no',
        'passport_issue_date_bs',
        'passport_issue_district_id',
        'national_id_no',
        'nid_issue_date_bs',
        'nid_issue_date_ad',
        'nid_issue_district_id',
        'id_issue_date_bs',
        'id_issue_date_ad',
        'id_issue_district_id',
        'pan_vat_no',
        'pan_vat_registration_date_bs',
        'pan_vat_registration_date_ad',
        'gender_id',
        'province_id',
        'district_id',
        'local_level_id',
        'ward_no',
        'tole',
        'tole_np',
        'house_no',
        'latitude',
        'longitude',
        'location_name',
        'temporary_province_id',
        'temporary_district_id',
        'temporary_local_level_id',
        'temporary_ward_no',
        'temporary_tole',
        'temporary_tole_np',
        'temporary_house_no',
        'temporary_latitude',
        'temporary_longitude',
        'temporary_location_name',
        'dob_bs',
        'dob_ad',
        'marital_status',
        'marital_status_other',
        'religion',
        'religion_other',
        'phone_no',
        'mobile_number',
        'email_id',
        'occupation_id',
        'payment_source_id',
        'payment_source_other',
        'is_politically_exposed_person',
        'party_inspection_category_id',
    ];

    protected $casts = [
        'nid_issue_date_ad' => 'date',
        'id_issue_date_ad' => 'date',
        'pan_vat_registration_date_ad' => 'date',
        'dob_ad' => 'date',
        'is_politically_exposed_person' => 'boolean',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function customerType()
    {
        return $this->belongsTo(LookupValue::class, 'customer_type_id');
    }
    public function honour()
    {
        return $this->belongsTo(LookupValue::class, 'honour_id');
    }
    public function idType()
    {
        return $this->belongsTo(LookupValue::class, 'id_type_id');
    }
    public function idIssueDistrict()
    {
        return $this->belongsTo(District::class, 'id_issue_district_id');
    }
    public function passportIssueDistrict()
    {
        return $this->belongsTo(District::class, 'passport_issue_district_id');
    }
    public function nidIssueDistrict()
    {
        return $this->belongsTo(District::class, 'nid_issue_district_id');
    }
    public function gender()
    {
        return $this->belongsTo(LookupValue::class, 'gender_id');
    }
    public function province()
    {
        return $this->belongsTo(LookupValue::class, 'province_id');
    }
    public function district()
    {
        return $this->belongsTo(District::class, 'district_id');
    }
    public function localLevel()
    {
        return $this->belongsTo(Municipality::class, 'local_level_id');
    }
    public function occupation()
    {
        return $this->belongsTo(LookupValue::class, 'occupation_id');
    }
    public function paymentSource()
    {
        return $this->belongsTo(LookupValue::class, 'payment_source_id');
    }
    public function partyInspectionCategory()
    {
        return $this->belongsTo(LookupValue::class, 'party_inspection_category_id');
    }
}
