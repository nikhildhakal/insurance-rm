<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One commission voucher: an agent's commission for many policies. Records only; posts nothing. */
class CommissionPayment extends Model
{
    protected $fillable = [
        'voucher_no', 'agent_id', 'branch_id', 'fiscal_year_id', 'payment_date',
        'total_commission', 'total_tds', 'total_net', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date:Y-m-d',
            'total_commission' => 'decimal:2',
            'total_tds' => 'decimal:2',
            'total_net' => 'decimal:2',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(CommissionPaymentItem::class);
    }
}
