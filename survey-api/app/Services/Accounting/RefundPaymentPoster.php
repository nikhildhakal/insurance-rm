<?php

namespace App\Services\Accounting;

use App\Models\Account\TransactionEntry;
use App\Models\Account\TransactionType;
use App\Models\Client;
use App\Models\FiscalYear;
use App\Models\Policy;
use Illuminate\Support\Facades\DB;

/**
 * Refund payment (PV) for a refund / cancellation policy, posted with the credit note:
 *
 *    Dr Party Account (tagged to the customer)   refund amount
 *    Cr the bank the refund is paid from         refund amount
 *
 * The amount and the party head are what the refund/cancellation premium voucher credited
 * to the customer, so the payment clears exactly that balance. Nothing is posted when the
 * customer is owed nothing. One per policy; posted in the caller's transaction.
 */
class RefundPaymentPoster
{
    public const SOURCE = 'refund_payment';

    public function __construct(
        private readonly VoucherNumber $voucherNumber,
        private readonly BankReconciliationService $reconciliation,
    ) {}

    /**
     * Pure: no database.
     *
     * @param  list<array{chart_of_account_id: int, amount: float}>  $owed  customer balance per party head (credit − debit)
     * @return list<VoucherLine>
     */
    public static function lines(array $owed, ?int $bankLedgerId, int $clientId, string $bankNarration): array
    {
        $owed = array_values(array_filter($owed, fn ($row) => round($row['amount'], 2) > 0));
        if (!$owed) {
            return [];
        }
        if (!$bankLedgerId) {
            throw new PolicyVoucherException(['The refund bank account has no ledger head.']);
        }

        $lines = [];
        $total = 0.0;
        foreach ($owed as $row) {
            $amount = round($row['amount'], 2);
            $total += $amount;
            $lines[] = new VoucherLine(
                component: 'party_receivable',
                chartOfAccountId: (int) $row['chart_of_account_id'],
                debit: $amount,
                credit: 0.0,
                narration: 'Party Account (refund paid)',
                partyType: Client::class,
                partyId: $clientId,
            );
        }
        $lines[] = new VoucherLine(
            component: ReceiptVoucherBuilder::COMPONENT_BANK,
            chartOfAccountId: $bankLedgerId,
            debit: 0.0,
            credit: round($total, 2),
            narration: $bankNarration,
        );

        return $lines;
    }

    /** What the refund voucher left owing to the customer; 0 when nothing is owed. */
    public function refundAmount(int $policyId): float
    {
        return round(array_sum(array_column($this->owed($policyId), 'amount')), 2);
    }

    /**
     * @throws PolicyVoucherException when the refund can't be posted
     */
    public function post(int $policyId, ?int $bankAccountId, ?int $userId, string $date, ?string $creditNoteNo = null, ?string $reference = null): ?TransactionEntry
    {
        $existing = TransactionEntry::query()->where('source_type', self::SOURCE)->where('source_id', $policyId)->first();
        if ($existing) {
            return $existing;
        }

        $policy = Policy::query()->findOrFail($policyId);
        $owed = $this->owed($policyId);
        if (round(array_sum(array_column($owed, 'amount')), 2) <= 0) {
            return null;
        }

        $bank = $bankAccountId ? DB::table('bank_accounts')->whereNull('deleted_at')->where('id', $bankAccountId)->first() : null;
        if (!$bank) {
            throw new PolicyVoucherException(['Select the bank the refund is paid from.']);
        }
        if (!$bank->is_active) {
            throw new PolicyVoucherException(["Bank account {$bank->nickname} is inactive."]);
        }

        $narration = mb_substr(implode(' ', array_filter([
            'Refund paid',
            $reference ? "ref. {$reference}" : null,
            '('.trim("{$bank->bank_name} {$bank->account_number}").')',
        ])), 0, 255);
        $lines = self::lines($owed, $bank->chart_of_account_id ? (int) $bank->chart_of_account_id : null, (int) $policy->client_id, $narration);

        $type = TransactionType::query()->findOrFail(TransactionType::idForSlug(TransactionType::PAYMENT_VOUCHER));
        $rows = array_map(fn (VoucherLine $line) => $line->toTransactionAttributes(), $lines);
        $this->reconciliation->guardVoucher(null, $rows, $date);

        $entry = TransactionEntry::create([
            'user_id' => $userId ?? $policy->approved_by,
            'vendor_id' => null,
            'policy_id' => $policy->id,
            'client_id' => $policy->client_id,
            'source_type' => self::SOURCE,
            'source_id' => $policy->id,
            'transaction_type_id' => $type->id,
            'fiscal_year_id' => FiscalYear::idForDate($date) ?? $policy->fiscal_year_id,
            'voucher_no' => $this->voucherNumber->reserve($type->voucherPrefix(), $date),
            'transaction_date' => $date,
            'description' => sprintf('Refund payment for policy %s%s',
                $policy->policy_number ?: "#{$policy->id}",
                $creditNoteNo ? ", credit note {$creditNoteNo}" : ''),
        ]);
        foreach ($rows as $row) {
            $entry->transactions()->create($row);
        }

        return $entry;
    }

    /**
     * Customer lines on the policy's refund/cancellation premium voucher, per ledger head.
     *
     * @return list<array{chart_of_account_id: int, amount: float}>
     */
    private function owed(int $policyId): array
    {
        return DB::table('transactions as t')
            ->join('transaction_entries as te', 'te.id', '=', 't.transaction_entry_id')
            ->whereNull('te.deleted_at')
            ->whereNull('t.deleted_at')
            ->where('te.policy_id', $policyId)
            ->where('te.transaction_type_id', TransactionType::idForSlug(TransactionType::PREMIUM_VOUCHER))
            ->where('t.party_type', Client::class)
            ->groupBy('t.chart_of_account_id')
            ->selectRaw('t.chart_of_account_id, SUM(t.credit_amount) - SUM(t.debit_amount) as amount')
            ->get()
            ->map(fn ($row) => ['chart_of_account_id' => (int) $row->chart_of_account_id, 'amount' => round((float) $row->amount, 2)])
            ->all();
    }
}
