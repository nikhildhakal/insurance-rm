<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkshopDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'workshop_id',
        'pan',
        'name_eng',
        'name_nep',
        'address',
        'ward',
        'office',
        'effective_registration_date',
        'trade_name_eng',
        'trade_name_nep',
        'main_business',
        'pan_registration_detail',
        'pan_tax_clearance',
        'vat_pan_verified',
    ];

    protected $casts = [
        'pan_registration_detail' => 'array',
        'pan_tax_clearance' => 'array',
        'vat_pan_verified' => 'boolean',
    ];

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }
}
