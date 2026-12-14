<?php

namespace App\Models\Account;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BankStatementLine extends Model
{
    use SoftDeletes;

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_IMPORT = 'import';

    protected $fillable = [
        'bank_statement_id',
        'transaction_date',
        'reference',
        'description',
        'amount',
        'running_balance',
        'source_type',
        'source_row_number',
        'created_by',
        'excluded_by',
        'excluded_at',
        'exclusion_reason',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date:Y-m-d',
            'amount' => 'decimal:2',
            'running_balance' => 'decimal:2',
            'source_row_number' => 'integer',
            'excluded_at' => 'datetime',
        ];
    }

    public function bankStatement(): BelongsTo
    {
        return $this->belongsTo(BankStatement::class);
    }

    public function matchGroups(): BelongsToMany
    {
        return $this->belongsToMany(
            BankReconciliationMatchGroup::class,
            'bank_reconciliation_group_lines',
            'statement_line_id',
            'match_group_id'
        )->withTimestamps();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function excludedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'excluded_by');
    }
}
