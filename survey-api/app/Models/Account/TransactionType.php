<?php

namespace App\Models\Account;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransactionType extends Model
{
    use SoftDeletes;

    // Posted automatically by the system.
    public const PREMIUM_VOUCHER = 'premium-voucher';
    public const RECEIPT_VOUCHER = 'receipt-voucher';
    public const CLAIM_VOUCHER = 'claim-voucher';
    public const REINSURANCE_VOUCHER = 'reinsurance-voucher';

    // Entered by accounts staff.
    public const JOURNAL_VOUCHER = 'journal-voucher';
    public const PAYMENT_VOUCHER = 'payment-voucher';
    public const BANK_RECEIPT_VOUCHER = 'bank-receipt-voucher';

    /** Fixed voucher types: slug => [name, code, auto]. They can't be renamed or deleted. */
    public const TYPES = [
        self::PREMIUM_VOUCHER => ['Premium Voucher', 'PR', true],
        self::RECEIPT_VOUCHER => ['Receipt Voucher', 'RV', true],
        self::CLAIM_VOUCHER => ['Claim Voucher', 'CR', true],
        self::REINSURANCE_VOUCHER => ['Reinsurance Voucher', 'RI', true],
        self::JOURNAL_VOUCHER => ['Journal Voucher', 'JV', false],
        self::PAYMENT_VOUCHER => ['Payment Voucher', 'PV', false],
        self::BANK_RECEIPT_VOUCHER => ['Bank Receipt Voucher', 'BRV', false],
    ];

    /** Voucher numbers of types created before the fixed list. */
    public const LEGACY_PREFIX = 'TX';

    protected $appends = ['is_system', 'is_auto'];

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'code',
    ];

    public static function idForSlug(string $slug): int
    {
        return static::where('slug', $slug)->valueOrFail('id');
    }

    public static function manualSlugs(): array
    {
        return array_keys(array_filter(self::TYPES, fn (array $type) => ! $type[2]));
    }

    /** Types the system posts (premium, receipt, claim, reinsurance). */
    public static function autoSlugs(): array
    {
        return array_keys(array_filter(self::TYPES, fn (array $type) => $type[2]));
    }

    /** Types staff may pick when entering a voucher by hand. */
    public function scopeManual(Builder $query): Builder
    {
        return $query->whereIn('slug', self::manualSlugs());
    }

    public function getIsSystemAttribute(): bool
    {
        return array_key_exists((string) $this->slug, self::TYPES);
    }

    public function getIsAutoAttribute(): bool
    {
        return self::TYPES[$this->slug][2] ?? false;
    }

    public function isManual(): bool
    {
        return $this->is_system && ! $this->is_auto;
    }

    public function voucherPrefix(): string
    {
        return $this->code ?: self::LEGACY_PREFIX;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
