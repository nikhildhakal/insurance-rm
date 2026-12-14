<?php

namespace App\Models\Account;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'transaction_entry_id',
        'chart_of_account_id',
        'general_ledger',
        'description',
        'cheque_number',
        'debit_amount',
        'credit_amount',
        'party_type',
        'party_id',
    ];

    protected function casts(): array
    {
        return [
            'debit_amount' => 'decimal:2',
            'credit_amount' => 'decimal:2',
        ];
    }

    public function transactionEntry()
    {
        return $this->belongsTo(TransactionEntry::class);
    }

    public function chartOfAccount()
    {
        return $this->belongsTo(ChartOfAccount::class);
    }

    /** Client or agent this control-account line belongs to (sub-ledger tag). */
    public function party(): MorphTo
    {
        return $this->morphTo();
    }

    public function reconciliationMatchGroups(): BelongsToMany
    {
        return $this->belongsToMany(
            BankReconciliationMatchGroup::class,
            'bank_reconciliation_group_transactions',
            'transaction_id',
            'match_group_id'
        )->withTimestamps();
    }

    public function reconciliationOutstandingItems(): HasMany
    {
        return $this->hasMany(BankReconciliationOutstandingItem::class);
    }
}
