<?php

namespace App\Models;

use App\Models\Account\TransactionEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Policy extends Model
{
    use SoftDeletes;

    public const DOCUMENT_TYPE_DRAFT = 'draft';
    public const DOCUMENT_TYPE_DEBIT_NOTE = 'debit_note';

    public const POLICY_TYPE_FRESH = 'fresh_policy';
    public const POLICY_TYPE_RENEWAL = 'renewal_policy';
    public const POLICY_TYPE_ADDITIONAL = 'additional_policy';
    public const POLICY_TYPE_REFUND = 'refund_policy';
    public const POLICY_TYPE_ENDORSEMENT = 'endorsement';
    public const POLICY_TYPE_NIL_ENDORSEMENT = 'nil_endorsement';
    public const POLICY_TYPE_OWNERSHIP_TRANSFER = 'ownership_transfer';

    public const ENDORSEMENT_TYPES = [
        'additional_endorsement',
        'refund_endorsement',
        'cancellation_endorsement',
        'ownership_transfer_endorsement',
        'nil_endorsement',
    ];

    public const MOTOR_DEPARTMENT_CODE = 'MOT';

    protected $attributes = [
        'document_type' => self::DOCUMENT_TYPE_DRAFT,
        'policy_type' => self::POLICY_TYPE_FRESH,
    ];

    protected $fillable = [
        'policy_number',
        'document_no',
        'document_type',
        'policy_type',
        'endorsement_type',
        'type_of_insurance',
        'type_of_coverage',
        'co_insured_company',
        'co_insured_percentage',
        'proposal_date',
        'issue_date_ad',
        'policy_period_from',
        'policy_period_to',
        'client_id',
        'agent_id',
        'parent_policy_id',
        'department_id',
        'product_id',
        'branch_id',
        'fiscal_year_id',
        'policy_data',
        'risk_premium',
        'calculation_result',
        'policy_summary',
        'formula_setting_id',
        'formula_settings_version',
        'warranties',
        'status',
        'verified_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'policy_data' => 'array',
            'risk_premium' => 'array',
            'calculation_result' => 'array',
            'policy_summary' => 'array',
            'warranties' => 'array',
            'co_insured_percentage' => 'decimal:2',
            'proposal_date' => 'date',
            'issue_date_ad' => 'date',
            'policy_period_from' => 'date',
            'policy_period_to' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    /** Claim damage type implied by a motor coverage; null when the coverage does not decide it. */
    public static function claimDamageForCoverage(?string $coverage): ?string
    {
        return match (strtolower(trim((string) $coverage))) {
            'comprehensive' => 'OD & TP',
            'third party' => 'TP',
            default => null,
        };
    }

    /** Motor coverage type, saved in policy_data as motorcycle_insurance_type (optionally suffixed). */
    public static function typeOfCoverageFrom(array $policyData): ?string
    {
        foreach ($policyData as $key => $value) {
            if (preg_match('/^motorcycle_insurance_type(_\d+)?$/', (string) $key) && is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return null;
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function documents()
    {
        return $this->hasMany(PolicyDocument::class);
    }

    public function taxInvoicePrintHistories()
    {
        return $this->hasMany(TaxInvoicePrintHistory::class);
    }

    public function creditNotePrintHistories()
    {
        return $this->hasMany(CreditNotePrintHistory::class);
    }

    public function parentPolicy()
    {
        return $this->belongsTo(self::class, 'parent_policy_id');
    }

    public function childPolicies()
    {
        return $this->hasMany(self::class, 'parent_policy_id');
    }

    public function fiscalYear()
    {
        return $this->belongsTo(FiscalYear::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /** Agent snapshot taken at approval. */
    /** Anything other than a fresh or renewal policy: endorsements, refunds, cancellations, ... */
    public function isEndorsement(): bool
    {
        return !in_array($this->policy_type ?? self::POLICY_TYPE_FRESH, [self::POLICY_TYPE_FRESH, self::POLICY_TYPE_RENEWAL], true)
            || filled($this->endorsement_type);
    }

    /**
     * Stamp duty: ownership transfers (policy or endorsement) carry it; every other
     * endorsement, refund and cancellation is exempt.
     */
    public function isStampExempt(): bool
    {
        if (self::isOwnershipTransfer($this->policy_type, $this->endorsement_type)) {
            return false;
        }

        return $this->isEndorsement();
    }

    public static function isOwnershipTransfer(?string $policyType, ?string $endorsementType): bool
    {
        return $policyType === self::POLICY_TYPE_OWNERSHIP_TRANSFER || $endorsementType === 'ownership_transfer_endorsement';
    }

    public const POLICY_TYPE_CANCELLATION = 'cancellation_policy';
    public const REVERSAL_POLICY_TYPES = [self::POLICY_TYPE_REFUND, self::POLICY_TYPE_CANCELLATION];
    public const REVERSAL_ENDORSEMENT_TYPES = ['refund_endorsement', 'cancellation_endorsement'];

    /** Refund / cancellation policies: they get a credit note instead of a tax invoice. */
    public static function isReversal(?string $policyType, ?string $endorsementType): bool
    {
        return in_array($policyType, self::REVERSAL_POLICY_TYPES, true)
            || in_array($endorsementType, self::REVERSAL_ENDORSEMENT_TYPES, true);
    }

    public function isRefundOrCancellation(): bool
    {
        return self::isReversal($this->policy_type, $this->endorsement_type);
    }

    /** Agent user snapshot taken at approval (from the policy's selected agency). */
    public function agent()
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    /** Accounting vouchers posted for this policy. */
    public function transactionEntries()
    {
        return $this->hasMany(TransactionEntry::class);
    }
}
