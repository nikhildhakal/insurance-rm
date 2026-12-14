<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A dated promotion an employee received.
 */
class Promotion extends Model
{
    protected $fillable = ['employee_id', 'promotion_title', 'description', 'promotion_date'];

    protected $casts = [
        'promotion_date' => 'date:Y-m-d',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
