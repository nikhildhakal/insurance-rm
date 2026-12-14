<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An emergency contact or dependent of an employee.
 */
class EmployeeContact extends Model
{
    protected $fillable = [
        'employee_id', 'relation_type_id', 'is_primary', 'is_dependent', 'contact_name',
        'work_phone', 'work_phone_ext', 'personal_phone', 'home_phone',
        'work_email', 'personal_email',
        'address1', 'address2', 'city', 'state', 'zip', 'country_id',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'is_dependent' => 'boolean',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function relationType(): BelongsTo
    {
        return $this->belongsTo(RelationType::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }
}
