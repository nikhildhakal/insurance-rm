<?php

namespace App\Models\Account;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Maps a policy voucher component (premium, VAT, commission, party, ...) for an
 * insurance class to the ledger head it posts to, and on which side.
 */
class AccountHeadMapping extends Model
{
    // Refund/cancellation posts the premium mapping with sides reversed; refund payment is a manual PV.
    // Claim (CR) and reinsurance (RI) mappings get added when those vouchers are designed.
    public const VOUCHER_PREMIUM = 'premium';       // PR
    public const VOUCHER_COLLECTION = 'collection'; // RV

    public const VOUCHER_TYPES = [
        self::VOUCHER_PREMIUM,
        self::VOUCHER_COLLECTION,
    ];

    // Premium categories a product's summary rows are tagged with (Summary settings).
    // Each is also the mapping `component` for that row's amount, mapped per class.
    public const COMPONENT_PREMIUM = 'premium';
    public const COMPONENT_THIRD_PARTY = 'third_party';
    public const COMPONENT_RSD_MD_ST = 'rsd_md_st';
    public const COMPONENT_PA = 'pa';
    public const COMPONENT_OTHER_INCOME = 'other_income'; // e.g. ownership transfer endorsement charge

    public const PREMIUM_CATEGORIES = [
        self::COMPONENT_PREMIUM => 'Premium',
        self::COMPONENT_THIRD_PARTY => 'Third Party',
        self::COMPONENT_RSD_MD_ST => 'RSD/MD/ST',
        self::COMPONENT_PA => 'PA',
        self::COMPONENT_OTHER_INCOME => 'Other Income',
    ];

    public const SIDE_DEBIT = 'debit';
    public const SIDE_CREDIT = 'credit';

    public const PARTY_CLIENT = 'client';
    public const PARTY_AGENT = 'agent';

    /**
     * Components each voucher type posts, from the Premium / Collection Mapping sheets.
     * Side and party tag are fixed per component; only the ledger head is chosen
     * (per class, or one row for all classes).
     *
     * @var array<string, array<string, array{label: string, side: string, party_role: ?string}>>
     */
    public const COMPONENTS = [
        self::VOUCHER_PREMIUM => [
            'party_receivable' => ['label' => 'Party Account (total receivable)', 'side' => self::SIDE_DEBIT, 'party_role' => self::PARTY_CLIENT],
            self::COMPONENT_PREMIUM => ['label' => 'Premium Income', 'side' => self::SIDE_CREDIT, 'party_role' => null],
            self::COMPONENT_THIRD_PARTY => ['label' => 'Third Party Premium Income', 'side' => self::SIDE_CREDIT, 'party_role' => null],
            self::COMPONENT_RSD_MD_ST => ['label' => 'RSD/MD/ST Premium Income', 'side' => self::SIDE_CREDIT, 'party_role' => null],
            self::COMPONENT_PA => ['label' => 'PA Premium Income', 'side' => self::SIDE_CREDIT, 'party_role' => null],
            self::COMPONENT_OTHER_INCOME => ['label' => 'Other Income', 'side' => self::SIDE_CREDIT, 'party_role' => null],
            'vat' => ['label' => 'VAT Payable', 'side' => self::SIDE_CREDIT, 'party_role' => null],
            'stamp_duty' => ['label' => 'Policy Stamp', 'side' => self::SIDE_CREDIT, 'party_role' => null],
            'agency_commission' => ['label' => 'Agency Commission Expense', 'side' => self::SIDE_DEBIT, 'party_role' => null],
            'tds_on_commission' => ['label' => 'TDS on Agency Commission', 'side' => self::SIDE_CREDIT, 'party_role' => null],
            'agent_payable' => ['label' => 'Agent Account (net commission)', 'side' => self::SIDE_CREDIT, 'party_role' => self::PARTY_AGENT],
        ],
        // The money received is debited to the ledger of the "Bank (Deposit To)" picked on
        // the collection, so it is not mapped here. TDS on Premium is mapped for manual
        // vouchers only; the auto receipt voucher doesn't post it.
        self::VOUCHER_COLLECTION => [
            'tds_on_premium' => ['label' => 'TDS on Premium', 'side' => self::SIDE_DEBIT, 'party_role' => null],
            'client_deposit' => ['label' => 'Customer Deposit (adjusted)', 'side' => self::SIDE_DEBIT, 'party_role' => self::PARTY_CLIENT],
            'party_receivable' => ['label' => 'Party Account (receipt)', 'side' => self::SIDE_CREDIT, 'party_role' => self::PARTY_CLIENT],
            'misc_income' => ['label' => 'Miscellaneous Income (rounding)', 'side' => self::SIDE_CREDIT, 'party_role' => null],
        ],
    ];

    /** @return array{label: string, side: string, party_role: ?string}|null */
    public static function componentDefinition(string $voucherType, string $component): ?array
    {
        return self::COMPONENTS[$voucherType][$component] ?? null;
    }

    protected $fillable = [
        'voucher_type',
        'component',
        'department_id',
        'chart_of_account_id',
        'side',
        'party_role',
        'sort_order',
        'is_active',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function chartOfAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Rows for a voucher type that apply to a class: class-specific rows plus
     * the all-class (null department) rows.
     */
    public function scopeForVoucher(Builder $query, string $voucherType, ?int $departmentId): Builder
    {
        return $query->where('voucher_type', $voucherType)
            ->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('department_id')
                ->when($departmentId, fn (Builder $q) => $q->orWhere('department_id', $departmentId)))
            ->orderBy('sort_order');
    }
}
