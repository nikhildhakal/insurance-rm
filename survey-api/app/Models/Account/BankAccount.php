<?php

namespace App\Models\Account;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

class BankAccount extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::deleting(function (BankAccount $account) {
            if ($account->statements()->withTrashed()->exists() || $account->events()->exists()) {
                throw ValidationException::withMessages(['bank_account' => 'Deactivate bank accounts with history instead of deleting them.']);
            }
        });
    }

    protected $fillable = [
        'chart_of_account_id',
        'bank_name',
        'nickname',
        'account_number',
        'currency',
        'reconciliation_start_date',
        'opening_balance',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'reconciliation_start_date' => 'date:Y-m-d',
            'opening_balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function chartOfAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class);
    }

    public function statements(): HasMany
    {
        return $this->hasMany(BankStatement::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(BankReconciliationEvent::class);
    }

    public function hasStatementHistory(): bool
    {
        return $this->statements()->withTrashed()->exists()
            || $this->events()->where('event_type', 'statement_created')->exists();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
