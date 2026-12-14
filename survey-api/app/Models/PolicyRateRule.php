<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PolicyRateRule extends Model
{
    use \App\Models\Concerns\HasSyncKey;

    use HasFactory;

    protected $fillable = [
        'department_id',
        'product_id',
        'field_key',
        'field_id',
        'linked_field',
        'linked_sort_order',
        'risk_description',
        'row_type',
        'group_key',
        'group_label',
        'rate',
        'suffix',
        'rate_type',
        'rate_formula_type',
        'selected_formula_key',
        'custom_formula_expression',
        'default_value',
        'sort_order',
    ];

    protected $casts = [
        'rate' => 'decimal:4',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
