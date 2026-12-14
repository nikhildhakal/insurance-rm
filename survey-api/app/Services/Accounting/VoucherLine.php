<?php

namespace App\Services\Accounting;

/** One debit or credit line of a policy voucher, ready to save as a `transactions` row. */
final class VoucherLine
{
    public function __construct(
        public readonly string $component,
        public readonly int $chartOfAccountId,
        public readonly float $debit,
        public readonly float $credit,
        public readonly string $narration,
        public readonly ?string $partyType = null,
        public readonly ?int $partyId = null,
    ) {}

    /** Attributes for Transaction::create(), minus transaction_entry_id. */
    public function toTransactionAttributes(): array
    {
        return [
            'chart_of_account_id' => $this->chartOfAccountId,
            'general_ledger' => $this->narration,
            'debit_amount' => $this->debit,
            'credit_amount' => $this->credit,
            'party_type' => $this->partyType,
            'party_id' => $this->partyId,
        ];
    }

    public function toArray(): array
    {
        return ['component' => $this->component] + $this->toTransactionAttributes();
    }
}
