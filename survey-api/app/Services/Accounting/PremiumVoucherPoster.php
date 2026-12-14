<?php

namespace App\Services\Accounting;

use App\Models\Account\TransactionEntry;
use App\Models\Account\TransactionType;
use App\Models\FiscalYear;
use App\Models\Policy;
use Illuminate\Support\Facades\DB;

/**
 * Posts a policy's premium voucher (PR), numbered PR-{Ymd}-{serial}, with its lines, in
 * the caller's transaction; one per policy:
 *
 *  - tax invoice generated: the premium voucher
 *  - credit note generated (refund / cancellation): the premium mapping with every side
 *    reversed
 *
 * Policies whose amounts are all zero (nil endorsements) post nothing.
 */
class PremiumVoucherPoster
{
    public function __construct(
        private readonly PremiumVoucherBuilder $builder,
        private readonly VoucherNumber $voucherNumber,
    ) {}

    /**
     * On tax invoice. Refunds / cancellations get a credit note instead, so post nothing here.
     *
     * @throws PolicyVoucherException when the voucher can't be built
     */
    public function post(int $policyId, ?int $userId, string $date, ?string $invoiceNo = null, ?int $invoiceFiscalYearId = null): ?TransactionEntry
    {
        $policy = Policy::query()->findOrFail($policyId);
        if ($policy->isRefundOrCancellation()) {
            return null;
        }

        return $this->postFor(
            $policy,
            fn () => $this->builder->forPolicy($policy),
            $userId,
            $date,
            $invoiceFiscalYearId,
            sprintf('Premium voucher for policy %s%s', $this->policyRef($policy), $invoiceNo ? ", tax invoice {$invoiceNo}" : ''),
        );
    }

    /**
     * On credit note, for refund / cancellation policies only.
     *
     * @throws PolicyVoucherException when the voucher can't be built
     */
    public function postCreditNote(int $policyId, ?int $userId, string $date, ?string $creditNoteNo = null): ?TransactionEntry
    {
        $policy = Policy::query()->findOrFail($policyId);
        if (!$policy->isRefundOrCancellation()) {
            return null;
        }

        return $this->postFor(
            $policy,
            fn () => $this->builder->refundForPolicy($policy),
            $userId,
            $date,
            null,
            sprintf('Refund/cancellation premium voucher for policy %s%s', $this->policyRef($policy), $creditNoteNo ? ", credit note {$creditNoteNo}" : ''),
        );
    }

    /** @param  callable(): list<VoucherLine>  $buildLines */
    private function postFor(Policy $policy, callable $buildLines, ?int $userId, string $date, ?int $fallbackFiscalYearId, string $description): ?TransactionEntry
    {
        $type = TransactionType::query()->findOrFail(TransactionType::idForSlug(TransactionType::PREMIUM_VOUCHER));
        $existing = TransactionEntry::query()
            ->where('policy_id', $policy->id)
            ->where('transaction_type_id', $type->id)
            ->first();
        if ($existing) {
            return $existing;
        }

        $lines = $buildLines();
        if (!$lines) {
            return null;
        }

        // The fiscal year the voucher date falls in; else the invoice's (policy's) fiscal year.
        $fiscalYearId = FiscalYear::idForDate($date) ?? $fallbackFiscalYearId ?? $policy->fiscal_year_id;

        return DB::transaction(function () use ($policy, $userId, $date, $type, $lines, $fiscalYearId, $description) {
            $entry = TransactionEntry::create([
                'user_id' => $userId ?? $policy->approved_by,
                'vendor_id' => null,
                'policy_id' => $policy->id,
                'client_id' => $policy->client_id,
                'transaction_type_id' => $type->id,
                'fiscal_year_id' => $fiscalYearId,
                'voucher_no' => $this->voucherNumber->reserve($type->voucherPrefix(), $date),
                'transaction_date' => $date,
                'description' => $description,
            ]);

            foreach ($lines as $line) {
                $entry->transactions()->create($line->toTransactionAttributes());
            }

            return $entry;
        });
    }

    private function policyRef(Policy $policy): string
    {
        return $policy->policy_number ?: "#{$policy->id}";
    }
}
