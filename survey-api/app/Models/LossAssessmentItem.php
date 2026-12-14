<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LossAssessmentItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'claim_id',
        'type',
        'tp_vehicle_particular_id',
        'bill_no',
        'item_name',
        'item_type',
        'quantity',
        'rate',
        'discount_percentage',
        'claimed_amount',
        'assessed_amount',
        'depreciation_percentage',
        'depreciation_amount',
        'salvage_percentage',
        'salvage_amount',
        'tax_type',
        'tax_amount',
        'total_amount',
        'remarks',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'rate' => 'decimal:2',
        'discount_percentage' => 'decimal:2',
        'claimed_amount' => 'decimal:2',
        'assessed_amount' => 'decimal:2',
        'depreciation_percentage' => 'decimal:2',
        'depreciation_amount' => 'decimal:2',
        'salvage_percentage' => 'decimal:2',
        'salvage_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    public function claim()
    {
        return $this->belongsTo(Claim::class);
    }

    public function tpVehicleParticular()
    {
        return $this->belongsTo(VehicleParticular::class, 'tp_vehicle_particular_id');
    }
}
