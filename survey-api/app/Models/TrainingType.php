<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A kind of training, e.g. technical or safety.
 */
class TrainingType extends Model
{
    protected $fillable = ['name'];

    public function trainings(): HasMany
    {
        return $this->hasMany(Training::class);
    }
}
