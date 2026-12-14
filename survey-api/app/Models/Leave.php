<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A leave request by an employee.
 */
class Leave extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_REJECTED, self::STATUS_CANCELLED];

    /** Pending and approved leaves hold their days and block overlapping requests. */
    public const ACTIVE_STATUSES = [self::STATUS_PENDING, self::STATUS_APPROVED];

    public const HALF_DAYS = ['first_half', 'second_half'];

    protected $fillable = [
        'employee_id', 'leave_type_id', 'fiscal_year_id', 'start_date', 'end_date', 'half_day', 'total_days',
        'leave_reason', 'remarks', 'status', 'requested_by', 'decided_by', 'decided_at',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'total_days' => 'decimal:1',
        'decided_at' => 'datetime',
    ];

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

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /** Leaves overlapping the given date range (inclusive). */
    public function scopeOverlapping(Builder $query, string $from, string $to): Builder
    {
        // whereDate: compares the date part only, whatever the column's stored format.
        return $query->whereDate('start_date', '<=', $to)->whereDate('end_date', '>=', $from);
    }
}
