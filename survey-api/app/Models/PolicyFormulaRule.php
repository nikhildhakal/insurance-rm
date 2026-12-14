<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PolicyFormulaRule extends Model
{
    protected $fillable = [
        'department_id',
        'product_id',
        'field_key',
        'particular',
        'input_key',
        'section',
        'rule_type',
        'formula_config',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'formula_config' => 'array',
        'is_active' => 'boolean',
    ];
}
