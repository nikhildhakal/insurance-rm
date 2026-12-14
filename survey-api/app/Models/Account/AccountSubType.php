<?php

namespace App\Models\Account;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

class AccountSubType extends Model
{
    use SoftDeletes;

    /** Account sub types are the ledger groups: they may sit inside one another. */
    protected static function booted(): void
    {
        static::deleting(function (AccountSubType $subtype) {
            if ($subtype->children()->exists()) {
                throw ValidationException::withMessages(['subtype' => 'This group contains other groups. Move or delete them first.']);
            }
            if ($subtype->chartOfAccounts()->whereHas('bankAccount', fn ($q) => $q->withTrashed())->exists()) {
                throw ValidationException::withMessages(['subtype' => 'This group contains a bank ledger and cannot be deleted.']);
            }
        });
        static::updating(function (AccountSubType $subtype) {
            if ($subtype->isDirty('account_type_id') && $subtype->chartOfAccounts()->whereHas('bankAccount', fn ($q) => $q->withTrashed())->exists()) {
                $type = AccountType::find($subtype->account_type_id);
                if ($type?->slug !== 'assets' || ! $type?->status) {
                    throw ValidationException::withMessages(['account_type_id' => 'A group containing bank ledgers must remain under active assets.']);
                }
            }
        });
    }

    protected $fillable = [
        'user_id',
        'account_type_id',
        'code',
        'name',
        'parent_id',
        'sort_order',
    ];

    protected $casts = ['sort_order' => 'integer'];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * The group and everything under it, deleted groups included: their ledgers are still in the books.
     * Visited ids are skipped, so a loop in the data ends.
     *
     * @return list<int>
     */
    public static function descendantIds(int $id): array
    {
        $ids = [$id];
        $level = [$id];
        while ($level) {
            $level = array_values(array_diff(
                self::withTrashed()->whereIn('parent_id', $level)->pluck('id')->map(fn ($child) => (int) $child)->all(), $ids));
            $ids = [...$ids, ...$level];
        }

        return $ids;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function accountType()
    {
        return $this->belongsTo(AccountType::class);
    }

    public function chartOfAccounts()
    {
        return $this->hasMany(ChartOfAccount::class);
    }
}
