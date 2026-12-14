<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkshopRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'workshop_id',
        'company_id',
        'model_id',
        'item_id',
        'rate',
        'quantity',
        'quotation_amount',
        'assessed_amount',
        'date',
        'bill_type',
        'remarks',
    ];

    protected $casts = [
        'date' => 'date',
        'rate' => 'decimal:2',
        'quotation_amount' => 'decimal:2',
        'assessed_amount' => 'decimal:2',
    ];

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function vehicleModel(): BelongsTo
    {
        return $this->belongsTo(VehicleModel::class, 'model_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
