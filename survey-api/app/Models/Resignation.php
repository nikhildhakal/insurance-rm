<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An employee's resignation; resignation_date is the last working day.
 */
class Resignation extends Model
{
    protected $fillable = ['employee_id', 'notice_date', 'resignation_date', 'description'];

    protected $casts = [
        'notice_date' => 'date:Y-m-d',
        'resignation_date' => 'date:Y-m-d',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
