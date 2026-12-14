<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommissionPaymentItem extends Model
{
    protected $fillable = ['commission_payment_id', 'policy_id', 'actual_premium', 'premium', 'commission', 'tds', 'net'];

    protected function casts(): array
    {
        return array_fill_keys(['actual_premium', 'premium', 'commission', 'tds', 'net'], 'decimal:2');
    }
}
