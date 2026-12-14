<?php

namespace App\Models\Account;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

class ChartOfAccount extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::deleting(function (ChartOfAccount $account) {
            if ($account->bankAccount()->withTrashed()->exists()) {
                throw ValidationException::withMessages(['account' => 'Deactivate the linked bank account instead of deleting its ledger.']);
            }
        });
        static::updating(function (ChartOfAccount $account) {
            if ($account->isDirty('account_sub_type_id') && $account->bankAccount()->withTrashed()->exists()) {
                $type = AccountSubType::find($account->account_sub_type_id)?->accountType;
                if ($type?->slug !== 'assets' || ! $type?->status) {
                    throw ValidationException::withMessages(['account_sub_type_id' => 'A bank ledger must remain an active asset account.']);
                }
            }
        });
    }

    protected $fillable = [
        'user_id',
        'account_sub_type_id',
        'code',
        'budget_code',
        'account_name',
        'remarks',
        'sort_order',
    ];

    protected $casts = ['sort_order' => 'integer'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function accountSubType()
    {
        return $this->belongsTo(AccountSubType::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function bankAccount(): HasOne
    {
        return $this->hasOne(BankAccount::class);
    }
}
