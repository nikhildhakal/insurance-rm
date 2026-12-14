<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An award given to an employee, with an optional gift, cash amount and photo.
 */
class Award extends Model
{
    protected $fillable = ['employee_id', 'award_type_id', 'award_date', 'gift', 'cash', 'award_information', 'award_photo'];

    protected $casts = [
        'award_date' => 'date:Y-m-d',
        'cash' => 'decimal:2',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function awardType(): BelongsTo
    {
        return $this->belongsTo(AwardType::class);
    }
}
