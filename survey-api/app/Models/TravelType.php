<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * How a travel is arranged, e.g. company arranged or self arranged.
 */
class TravelType extends Model
{
    protected $fillable = ['name'];

    public function travels(): HasMany
    {
        return $this->hasMany(Travel::class);
    }
}
