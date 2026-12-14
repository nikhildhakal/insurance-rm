<?php

namespace App\Models\Account;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BankReconciliationMatchGroup extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_VOIDED = 'voided';

    public const METHOD_MANUAL = 'manual';

    public const METHOD_SUGGESTED = 'suggested';

    public const METHOD_VOUCHER = 'voucher';

    protected $fillable = [
        'bank_statement_id',
        'match_method',
        'status',
        'matched_by',
        'matched_at',
        'voided_by',
        'voided_at',
        'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'matched_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function bankStatement(): BelongsTo
    {
        return $this->belongsTo(BankStatement::class);
    }

    public function statementLines(): BelongsToMany
    {
        return $this->belongsToMany(
            BankStatementLine::class,
            'bank_reconciliation_group_lines',
            'match_group_id',
            'statement_line_id'
        )->withTrashed()->withTimestamps();
    }

    public function transactions(): BelongsToMany
    {
        return $this->belongsToMany(
            Transaction::class,
            'bank_reconciliation_group_transactions',
            'match_group_id',
            'transaction_id'
        )->withTrashed()->withTimestamps();
    }

    public function matchedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'matched_by');
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }
}
