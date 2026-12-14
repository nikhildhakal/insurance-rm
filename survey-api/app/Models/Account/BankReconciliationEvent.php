<?php

namespace App\Models\Account;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BankReconciliationEvent extends Model
{
    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Reconciliation events are immutable.'));
        static::deleting(fn () => throw new \LogicException('Reconciliation events are immutable.'));
    }

    public const UPDATED_AT = null;

    protected $fillable = [
        'bank_account_id',
        'bank_statement_id',
        'user_id',
        'event_type',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function bankStatement(): BelongsTo
    {
        return $this->belongsTo(BankStatement::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
