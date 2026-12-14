<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WarningType extends Model
{
    protected $fillable = ['name'];

    public function warnings(): HasMany
    {
        return $this->hasMany(Warning::class);
    }
}
