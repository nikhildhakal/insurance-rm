<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FieldOfficer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name_english', 'name_nepali', 'designation', 'branch_id', 'full_address',
        'province', 'district', 'local_level', 'ward_number', 'tole',
        'appointed_date_bs', 'gender', 'contact_no', 'email', 'marketing_code', 'status',
    ];

    protected $hidden = ['deleted_at'];

    protected $appends = ['branch_name'];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function getBranchNameAttribute(): ?string
    {
        return $this->branch?->branch_name_english;
    }
}
