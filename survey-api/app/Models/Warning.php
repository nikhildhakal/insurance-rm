<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A warning issued to an employee.
 */
class Warning extends Model
{
    public const STATUS_UNSOLVED = 'unsolved';

    public const STATUS_SOLVED = 'solved';

    public const STATUSES = [self::STATUS_UNSOLVED, self::STATUS_SOLVED];

    protected $fillable = ['employee_id', 'warning_type_id', 'subject', 'description', 'warning_date', 'status'];

    protected $attributes = ['status' => self::STATUS_UNSOLVED];

    protected $casts = [
        'warning_date' => 'date:Y-m-d',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function warningType(): BelongsTo
    {
        return $this->belongsTo(WarningType::class);
    }

    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }
}
