<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An employee holding a hierarchy level over one area. Only the area column of the
 * level's scope is set (none for a company-wide level).
 */
class HierarchyAssignment extends Model
{
    protected $fillable = ['hierarchy_level_id', 'employee_id', 'hr_department_id', 'province', 'branch_id'];

    protected $casts = [
        'hierarchy_level_id' => 'integer',
        'employee_id' => 'integer',
        'hr_department_id' => 'integer',
        'branch_id' => 'integer',
    ];

    public function level(): BelongsTo
    {
        return $this->belongsTo(HierarchyLevel::class, 'hierarchy_level_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(HrDepartment::class, 'hr_department_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
