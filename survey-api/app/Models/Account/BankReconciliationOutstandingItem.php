<?php

namespace App\Models\Account;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankReconciliationOutstandingItem extends Model
{
    protected $table = 'bank_reconciliation_outstandings';

    protected $fillable = [
        'bank_statement_id',
        'transaction_id',
        'signed_amount',
    ];

    protected function casts(): array
    {
        return [
            'signed_amount' => 'decimal:2',
        ];
    }

    public function bankStatement(): BelongsTo
    {
        return $this->belongsTo(BankStatement::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class)->withTrashed();
    }
}
