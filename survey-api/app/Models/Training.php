<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A training session run by a trainer for one or more employees.
 */
class Training extends Model
{
    public const STATUSES = ['pending', 'started', 'completed', 'terminated'];

    protected $fillable = [
        'training_type_id', 'trainer_id', 'start_date', 'end_date', 'training_cost',
        'status', 'description', 'remarks', 'created_by',
    ];

    protected $casts = [
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
        'training_cost' => 'decimal:2',
    ];

    public function trainingType(): BelongsTo
    {
        return $this->belongsTo(TrainingType::class);
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }

    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class);
    }
}
