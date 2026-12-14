<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'type_of_branch', 'regional_office_id', 'branch_name_english', 'branch_name_nepali',
        'branch_code', 'external_branch_code', 'branch_address', 'province', 'district',
        'local_level', 'ward_no', 'tole', 'phone_no', 'email',
        'latitude', 'longitude', 'location_name',
        'disabled',
    ];

    protected $casts = ['disabled' => 'boolean', 'latitude' => 'decimal:7', 'longitude' => 'decimal:7'];

    public function scopeActive($query)
    {
        return $query->where('disabled', false);
    }

    public function policies()
    {
        return $this->hasMany(Policy::class);
    }

    public function regionalOffice(): BelongsTo
    {
        return $this->belongsTo(RegionalOffice::class);
    }

    public function productSumInsuredLimits(): HasMany
    {
        return $this->hasMany(BranchProductLimit::class);
    }
}
