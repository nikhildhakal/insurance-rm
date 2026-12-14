<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientCompanyDetail extends Model
{
    protected $fillable = [
        'client_id', 'code', 'registration_no', 'registration_body', 'registration_date_bs',
        'registration_date_ad', 'registration_address', 'license_no', 'license_issued_by', 'license_issue_date_bs', 'website',
        'pan_vat_no', 'pan_vat_registration_date_bs', 'business_type',
    ];

    protected $casts = [
        'registration_date_ad' => 'date',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
