<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One logbook entry for a vehicle: a trip with its odometer readings and the
 * fuel filled that day.
 */
class VehicleLog extends Model
{
    protected $fillable = [
        'vehicle_id', 'employee_id', 'purpose_of_visit', 'visit_location',
        'starting_km', 'ending_km', 'log_date', 'fuel_quantity', 'fuel_amount', 'created_by',
    ];

    protected $casts = [
        'log_date' => 'date:Y-m-d',
        'starting_km' => 'decimal:2',
        'ending_km' => 'decimal:2',
        'fuel_quantity' => 'decimal:2',
        'fuel_amount' => 'decimal:2',
    ];

    protected $appends = ['distance_km'];

    /** Kilometres driven, once the ending reading is known. */
    public function getDistanceKmAttribute(): ?string
    {
        if ($this->ending_km === null || $this->starting_km === null) {
            return null;
        }

        return number_format((float) $this->ending_km - (float) $this->starting_km, 2, '.', '');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
