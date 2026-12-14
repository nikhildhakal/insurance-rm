<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AwardType extends Model
{
    protected $fillable = ['name'];

    public function awards(): HasMany
    {
        return $this->hasMany(Award::class);
    }
}
