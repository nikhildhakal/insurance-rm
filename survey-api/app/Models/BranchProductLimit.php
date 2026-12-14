<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchProductLimit extends Model
{
    protected $table = 'branch_product_sum_insured_limits';

    protected $fillable = [
        'branch_id',
        'product_id',
        'fiscal_year_id',
        'sum_insured_limit',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'sum_insured_limit' => 'decimal:2',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class);
    }

    public function updatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
