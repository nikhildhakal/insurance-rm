<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientSignatory extends Model
{
    protected $fillable = [
        'client_id', 'name', 'role', 'gender_id', 'dob_bs', 'dob_ad',
        'citizenship_no', 'citz_issue_date_bs', 'citz_issue_date_ad', 'citz_issue_district_id', 'grandfathers_name', 'photo_path',
        'mobile_number', 'email', 'pan_no', 'passport_no', 'passport_issue_country', 'passport_issue_date_bs',
        'fathers_name', 'mothers_name', 'occupation_id',
    ];

    protected $casts = [
        'dob_ad' => 'date',
        'citz_issue_date_ad' => 'date',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function gender() { return $this->belongsTo(LookupValue::class, 'gender_id'); }
    public function citzIssueDistrict() { return $this->belongsTo(District::class, 'citz_issue_district_id'); }
    public function occupation() { return $this->belongsTo(LookupValue::class, 'occupation_id'); }

    public function addresses()
    {
        return $this->morphMany(ClientAddress::class, 'addressable');
    }
}
