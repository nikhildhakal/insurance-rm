<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfile extends Model
{
    protected $fillable = [
        'user_id', 'nepali_name', 'honour', 'code', 'phone', 'passport_citizenship',
        'company_name', 'branch_code', 'location', 'address', 'designation',
        'contact_person', 'logo', 'license_no', 'agent_registration_no',
        'agent_marketing_code', 'vat_pan_no', 'digital_stamp',
        'digital_signature', 'agency_profile', 'technician_profile',
    ];

    protected function casts(): array
    {
        return [
            'agency_profile' => 'array',
            'technician_profile' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
