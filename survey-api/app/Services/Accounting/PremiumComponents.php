<?php

namespace App\Services\Accounting;

use App\Models\Account\AccountHeadMapping;

/**
 * Amounts a policy's premium voucher posts, keyed by AccountHeadMapping component.
 * Built from the saved premium summary by PremiumComponentExtractor.
 */
final class PremiumComponents
{
    /**
     * @param  array<string, float>  $amounts  component => amount (zero lines included)
     */
    public function __construct(
        public readonly array $amounts,
        public readonly float $commissionBase,
        public readonly float $commissionRate,
        public readonly float $tdsRate,
    ) {}

    public function amount(string $component): float
    {
        return $this->amounts[$component] ?? 0.0;
    }

    /** Debit total minus credit total (0 when the voucher balances). */
    public function imbalance(): float
    {
        $debit = 0.0;
        $credit = 0.0;
        foreach ($this->amounts as $component => $amount) {
            $side = AccountHeadMapping::componentDefinition(AccountHeadMapping::VOUCHER_PREMIUM, $component)['side'] ?? null;
            if ($side === AccountHeadMapping::SIDE_DEBIT) {
                $debit += $amount;
            } elseif ($side === AccountHeadMapping::SIDE_CREDIT) {
                $credit += $amount;
            }
        }

        return round($debit - $credit, 2);
    }

    public function toArray(): array
    {
        return [
            'amounts' => $this->amounts,
            'commission_base' => $this->commissionBase,
            'commission_rate' => $this->commissionRate,
            'tds_rate' => $this->tdsRate,
        ];
    }
}
