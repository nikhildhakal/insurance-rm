<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommissionTdsSetting extends Model
{
    protected $fillable = [
        'fiscal_year', 'department_id', 'agency_type', 'commission_percentage',
        'is_default', 'commission_tax_percentage', 'updated_by',
    ];

    protected $casts = [
        'commission_percentage' => 'decimal:2',
        'commission_tax_percentage' => 'decimal:2',
        'is_default' => 'boolean',
    ];

    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    public function updatedBy(): BelongsTo { return $this->belongsTo(User::class, 'updated_by'); }
}
