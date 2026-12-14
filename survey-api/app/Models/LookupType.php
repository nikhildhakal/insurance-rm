<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LookupType extends Model
{
    protected $fillable = [
        'code',
        'label',
        'value_type',
        'fixed_value',
        'is_active',
        'use_nepali',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'use_nepali' => 'boolean',
    ];

    public function values()
    {
        return $this->hasMany(LookupValue::class);
    }
}
