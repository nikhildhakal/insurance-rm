<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClasswiseVatSetting extends Model
{
    protected $fillable = ['fiscal_year', 'department_id', 'product_id', 'vat_percentage', 'is_default', 'updated_by'];
    protected $casts = ['vat_percentage' => 'decimal:2', 'is_default' => 'boolean'];
    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function updatedBy(): BelongsTo { return $this->belongsTo(User::class, 'updated_by'); }
}
