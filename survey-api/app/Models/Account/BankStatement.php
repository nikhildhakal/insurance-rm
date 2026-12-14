<?php

namespace App\Models\Account;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BankStatement extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_RECONCILING = 'reconciling';

    public const STATUS_CLOSED = 'closed';

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_UPLOAD = 'upload';

    public const SOURCE_MIXED = 'mixed';

    protected $hidden = ['source_file_path'];

    protected $fillable = [
        'bank_account_id',
        'period_start',
        'period_end',
        'opening_balance',
        'closing_balance',
        'status',
        'source_type',
        'source_file_name',
        'source_file_path',
        'source_file_mime',
        'source_file_hash',
        'book_balance_at_close',
        'outstanding_total_at_close',
        'adjusted_statement_balance_at_close',
        'difference_at_close',
        'created_by',
        'closed_by',
        'reopened_by',
        'closed_at',
        'reopened_at',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date:Y-m-d',
            'period_end' => 'date:Y-m-d',
            'opening_balance' => 'decimal:2',
            'closing_balance' => 'decimal:2',
            'book_balance_at_close' => 'decimal:2',
            'outstanding_total_at_close' => 'decimal:2',
            'adjusted_statement_balance_at_close' => 'decimal:2',
            'difference_at_close' => 'decimal:2',
            'closed_at' => 'datetime',
            'reopened_at' => 'datetime',
        ];
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(BankStatementLine::class);
    }

    public function matchGroups(): HasMany
    {
        return $this->hasMany(BankReconciliationMatchGroup::class);
    }

    public function outstandingItems(): HasMany
    {
        return $this->hasMany(BankReconciliationOutstandingItem::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(BankReconciliationEvent::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function reopenedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reopened_by');
    }
}
