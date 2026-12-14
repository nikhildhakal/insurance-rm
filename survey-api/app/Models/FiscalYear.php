<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FiscalYear extends Model
{
    protected $fillable = ['fiscal_year', 'start_date', 'start_date_bs', 'end_date', 'end_date_bs', 'year_of_operation', 'report_year', 'is_default', 'updated_by'];
    protected $casts = ['start_date' => 'date:Y-m-d', 'end_date' => 'date:Y-m-d', 'is_default' => 'boolean'];
    public function updatedBy(): BelongsTo { return $this->belongsTo(User::class, 'updated_by'); }

    /** The fiscal year whose start-end dates (AD) contain the date, if any. */
    public static function idForDate(string $date): ?int
    {
        $id = static::query()
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->orderByDesc('start_date')
            ->value('id');

        return $id ? (int) $id : null;
    }
}
