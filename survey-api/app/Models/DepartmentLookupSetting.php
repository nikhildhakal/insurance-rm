<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DepartmentLookupSetting extends Model
{
    protected $fillable = [
        'department_id',
        'label',
        'key',
        'value',
        'updated_by',
    ];

    protected $casts = [
        'value' => 'decimal:6',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
