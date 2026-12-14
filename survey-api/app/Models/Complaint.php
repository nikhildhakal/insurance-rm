<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A complaint one employee files against another.
 */
class Complaint extends Model
{
    public const STATUS_UNSOLVED = 'unsolved';

    public const STATUS_SOLVED = 'solved';

    public const STATUSES = [self::STATUS_UNSOLVED, self::STATUS_SOLVED];

    protected $fillable = ['complaint_from', 'complaint_against', 'complaint_title', 'description', 'complaint_date', 'status'];

    protected $attributes = ['status' => self::STATUS_UNSOLVED];

    protected $casts = [
        'complaint_date' => 'date:Y-m-d',
    ];

    public function complainant(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'complaint_from');
    }

    public function accused(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'complaint_against');
    }

    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }
}
