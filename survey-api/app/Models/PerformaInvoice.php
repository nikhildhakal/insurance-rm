<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PerformaInvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'claim_id',
        'invoice_type',
        'report_no',
        'subtotal',
        'vat_amount',
        'total',
        'fee_payable',
        'items',
        'remarks',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'vat_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'fee_payable' => 'decimal:2',
        'items' => 'array',
    ];

    public function claim()
    {
        return $this->belongsTo(Claim::class);
    }
}
