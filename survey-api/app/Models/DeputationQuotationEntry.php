<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeputationQuotationEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'deputation_quotation_id',
        'tp_vehicle_particular_id',
        'entry_type',
        'claim_type',
        'workshop_id',
        'amount',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function deputationQuotation(): BelongsTo
    {
        return $this->belongsTo(DeputationQuotation::class);
    }

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }
}
