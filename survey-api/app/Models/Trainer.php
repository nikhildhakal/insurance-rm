<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A person (in-house or external) who runs trainings.
 */
class Trainer extends Model
{
    protected $fillable = ['first_name', 'last_name', 'email', 'contact_no', 'expertise', 'address', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    protected $appends = ['full_name'];

    public function trainings(): HasMany
    {
        return $this->hasMany(Training::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }
}
