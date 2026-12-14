<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PolicyProductFormulaSetting extends Model
{
    protected $fillable = [
        'department_id',
        'product_id',
        'version',
        'settings_json',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'settings_json' => 'array',
        'is_active' => 'boolean',
    ];
}
