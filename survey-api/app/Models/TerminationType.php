<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TerminationType extends Model
{
    protected $fillable = ['name'];

    public function terminations(): HasMany
    {
        return $this->hasMany(Termination::class);
    }
}
