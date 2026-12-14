<?php

namespace App\Models\Account;

use App\Models\Policy;
use App\Models\User;
use App\Services\Accounting\BankReconciliationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransactionEntry extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'vendor_id',
        'policy_id',
        'transaction_type_id',
        'fiscal_year_id',
        'client_id',
        'source_type',
        'source_id',
        'voucher_no',
        'transaction_date',
        'description',
    ];

    public function client()
    {
        return $this->belongsTo(\App\Models\Client::class)->withTrashed();
    }

    public function fiscalYear()
    {
        return $this->belongsTo(\App\Models\FiscalYear::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getReconciliationLockReasonAttribute(): ?string
    {
        return app(BankReconciliationService::class)->lockReason($this);
    }

    public function getReconciliationLockedAttribute(): bool
    {
        return $this->reconciliation_lock_reason !== null;
    }

    /**
     * Vouchers posted by the system (policy vouchers, automatic types PR/RV/CR/RI) can't be
     * edited or deleted by hand: the policy and its documents depend on them.
     */
    public function getPostingLockReasonAttribute(): ?string
    {
        if ($this->source_type) {
            return 'Posted automatically from a '.str_replace('_', ' ', $this->source_type).'. It can\'t be edited or deleted here.';
        }
        if ($this->policy_id) {
            return 'Posted automatically for a policy. It can\'t be edited or deleted here; correct the policy and post a reversal instead.';
        }
        if ($this->transactionType?->is_system && $this->transactionType->is_auto) {
            return 'Posted automatically. It can\'t be edited or deleted here.';
        }

        return null;
    }

    /**
     * Voucher list filters: transaction type, date range, and entry ("auto" for vouchers the
     * system posts, "manual" for the rest; same rule as the posting lock above).
     */
    public function scopeListFilters(Builder $query, array $filters): Builder
    {
        $autoPosted = fn ($q) => $q->whereNotNull('source_type')
            ->orWhereNotNull('policy_id')
            ->orWhereHas('transactionType', fn ($type) => $type->whereIn('slug', TransactionType::autoSlugs()));

        return $query
            ->when($filters['transaction_type_id'] ?? null, fn ($q, $id) => $q->where('transaction_type_id', $id))
            ->when($filters['date_from'] ?? null, fn ($q, $date) => $q->whereDate('transaction_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($q, $date) => $q->whereDate('transaction_date', '<=', $date))
            ->when(($filters['entry'] ?? null) === 'auto', fn ($q) => $q->where($autoPosted))
            ->when(($filters['entry'] ?? null) === 'manual', fn ($q) => $q->whereNot($autoPosted));
    }

    public function getPostingLockedAttribute(): bool
    {
        return $this->posting_lock_reason !== null;
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function policy()
    {
        return $this->belongsTo(Policy::class);
    }

    public function transactionType()
    {
        return $this->belongsTo(TransactionType::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}
