<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A business trip by an employee, with its budget and approval status.
 */
class Travel extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_FIRST_LEVEL_APPROVAL = 'first_level_approval';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_PENDING, self::STATUS_FIRST_LEVEL_APPROVAL, self::STATUS_APPROVED, self::STATUS_REJECTED,
    ];

    public const TRAVEL_MODES = ['bus', 'train', 'plane', 'taxi', 'rental_car', 'other'];

    protected $table = 'travels';

    protected $fillable = [
        'employee_id', 'travel_type_id', 'purpose_of_visit', 'place_of_visit', 'description',
        'start_date', 'end_date', 'expected_budget', 'actual_budget', 'travel_mode', 'status',
    ];

    protected $casts = [
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
        'expected_budget' => 'decimal:2',
        'actual_budget' => 'decimal:2',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function travelType(): BelongsTo
    {
        return $this->belongsTo(TravelType::class);
    }
}
