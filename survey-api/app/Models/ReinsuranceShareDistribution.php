<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReinsuranceShareDistribution extends Model
{
    protected $fillable = [
        'company_id', 'treaty_type', 'department_id', 'product_id', 'year', 'type',
        'share_percent', 'commission_percent', 'broker_company_id', 'distribution_type',
        'created_by', 'updated_by',
    ];

    public function company() { return $this->belongsTo(ReinsuranceCompany::class, 'company_id'); }
    public function brokerCompany() { return $this->belongsTo(ReinsuranceCompany::class, 'broker_company_id'); }
    public function department() { return $this->belongsTo(Department::class); }
    public function product() { return $this->belongsTo(Product::class); }
}
