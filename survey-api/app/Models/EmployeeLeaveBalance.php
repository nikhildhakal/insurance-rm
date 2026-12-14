<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Days of one leave type granted to an employee for one fiscal year.
 */
class EmployeeLeaveBalance extends Model
{
    protected $fillable = ['employee_id', 'leave_type_id', 'fiscal_year_id', 'allocated_days', 'used_days'];

    protected $casts = [
        'allocated_days' => 'decimal:1',
        'used_days' => 'decimal:1',
    ];

    protected $appends = ['remaining_days'];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class);
    }

    /** Derived, never stored. May go negative if more leave was approved than allocated. */
    protected function remainingDays(): Attribute
    {
        return Attribute::get(fn () => number_format((float) $this->allocated_days - (float) $this->used_days, 1, '.', ''));
    }
}
