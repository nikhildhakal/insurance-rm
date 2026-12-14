<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Agent extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'honour',
        'name',
        'province_id',
        'district_id',
        'local_level_id',
        'ward_no',
        'tole',
        'date_of_birth',
        'citizenship_no',
        'citizenship_issue_district_id',
        'citizenship_issue_date',
        'pan_no',
        'mobile_no',
        'email',
        'gender',
        'agent_licence_no',
        'licence_issue_date',
        'licence_expiry_date',
        'father_name',
        'father_citizenship_no',
        'father_citizenship_issue_district_id',
        'father_province_id',
        'father_district_id',
        'father_local_level_id',
        'father_ward_no',
        'father_tole',
        'grandfather_name',
        'grandfather_citizenship_no',
        'grandfather_citizenship_issue_district_id',
        'grandfather_province_id',
        'grandfather_district_id',
        'grandfather_local_level_id',
        'grandfather_ward_no',
        'grandfather_tole',
        'mother_name',
        'spouse_name',
        'spouse_citizenship_no',
        'spouse_citizenship_issue_district_id',
        'spouse_province_id',
        'spouse_district_id',
        'spouse_local_level_id',
        'spouse_ward_no',
        'spouse_tole',
        'citizenship_document',
        'photo',
        'agent_licence_document',
        'pan_document',
        'certificate_document',
        'created_by',
        'updated_by',
    ];

    public function clients()
    {
        return $this->hasMany(Client::class);
    }
}
