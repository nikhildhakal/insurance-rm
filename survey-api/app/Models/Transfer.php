<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An employee's move between departments and/or branches.
 */
class Transfer extends Model
{
    protected $fillable = [
        'employee_id', 'from_hr_department_id', 'to_hr_department_id', 'from_branch_id', 'to_branch_id',
        'transfer_date', 'description',
    ];

    protected $casts = [
        'transfer_date' => 'date:Y-m-d',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function fromDepartment(): BelongsTo
    {
        return $this->belongsTo(HrDepartment::class, 'from_hr_department_id');
    }

    public function toDepartment(): BelongsTo
    {
        return $this->belongsTo(HrDepartment::class, 'to_hr_department_id');
    }

    public function fromBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'from_branch_id');
    }

    public function toBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }
}
