<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An employee's termination; termination_date is the last working day.
 */
class Termination extends Model
{
    protected $fillable = ['employee_id', 'termination_type_id', 'notice_date', 'termination_date', 'description'];

    protected $casts = [
        'notice_date' => 'date:Y-m-d',
        'termination_date' => 'date:Y-m-d',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function terminationType(): BelongsTo
    {
        return $this->belongsTo(TerminationType::class);
    }
}
