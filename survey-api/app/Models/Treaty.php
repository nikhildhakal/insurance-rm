<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Treaty extends Model
{
    protected $fillable = [
        'department_id', 'product_id', 'treaty_type', 'year', 'amount_limit',
        'percent_limit', 'calculation_type', 'sequence', 'distribution_type',
        'disabled', 'created_by', 'updated_by',
    ];

    protected $casts = ['disabled' => 'boolean'];

    public function department() { return $this->belongsTo(Department::class); }
    public function product() { return $this->belongsTo(Product::class); }
}
