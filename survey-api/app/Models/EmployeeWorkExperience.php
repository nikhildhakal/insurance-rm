<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A previous job held by an employee before joining.
 */
class EmployeeWorkExperience extends Model
{
    protected $fillable = ['employee_id', 'company_name', 'post', 'from_date', 'to_date', 'description'];

    protected $casts = [
        'from_date' => 'date:Y-m-d',
        'to_date' => 'date:Y-m-d',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
