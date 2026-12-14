<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * One clock-in/clock-out session of an employee. Each side records the IP,
 * browser GPS coordinates and a camera photo (storage path on the public disk).
 * Deleted rows are soft deleted and keep their data; only the photo files go.
 */
class Attendance extends Model
{
    use SoftDeletes;

    public const STATUS_PRESENT = 'present';

    public const STATUS_ABSENT = 'absent';

    protected $fillable = [
        'employee_id', 'attendance_date',
        'clock_in', 'clock_in_ip', 'clock_in_latitude', 'clock_in_longitude', 'clock_in_photo',
        'clock_out', 'clock_out_ip', 'clock_out_latitude', 'clock_out_longitude', 'clock_out_photo',
        'clock_in_out', 'time_late', 'early_leaving', 'overtime', 'total_work', 'total_rest',
        'attendance_status', 'edited_by',
    ];

    protected $casts = [
        'attendance_date' => 'date:Y-m-d',
        'clock_in_latitude' => 'decimal:7',
        'clock_in_longitude' => 'decimal:7',
        'clock_out_latitude' => 'decimal:7',
        'clock_out_longitude' => 'decimal:7',
        'clock_in_out' => 'boolean',
    ];

    protected $appends = ['clock_in_photo_url', 'clock_out_photo_url'];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** HR user who last added or corrected this row by hand. */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by');
    }

    /** Sessions still open (clocked in, not clocked out). */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('clock_in_out', true);
    }

    public function scopeOnDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('attendance_date', $date);
    }

    public function getClockInPhotoUrlAttribute(): ?string
    {
        return $this->clock_in_photo ? Storage::disk('public')->url($this->clock_in_photo) : null;
    }

    public function getClockOutPhotoUrlAttribute(): ?string
    {
        return $this->clock_out_photo ? Storage::disk('public')->url($this->clock_out_photo) : null;
    }
}
