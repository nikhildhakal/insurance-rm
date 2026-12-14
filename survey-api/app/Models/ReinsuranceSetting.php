<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReinsuranceSetting extends Model
{
    protected $fillable = [
        'department_id',
        'product_id',
        'date',
        'year',
        'risk_type',
        'direct_cession_percentage',
        'direct_cession_maximum_si_limit',
        'retention_percentage',
        'retention_maximum_si_limit',
        'retention',
        'quota_share_percentage',
        'quota_share_maximum_si_limit',
        'surplus',
        'total_treaty_limit',
        'created_by',
        'updated_by',
    ];

    public function department() { return $this->belongsTo(Department::class); }
    public function product() { return $this->belongsTo(Product::class); }
}
