<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReinsuranceDistribution extends Model
{
    protected $fillable = [
        'policy_id', 'department_id', 'product_id', 'year', 'row_order', 'section', 'calculation_type', 'is_total', 'is_remaining',
        'ri_company', 'broker', 'share_percentage', 'sum_insured', 'premium', 'ri_commission_rate',
        'ri_commission', 'tds_on_ri_commission', 'net_ri_commission', 'total_sum_insured', 'total_premium',
    ];

    protected $casts = ['is_total' => 'boolean', 'is_remaining' => 'boolean'];
}
