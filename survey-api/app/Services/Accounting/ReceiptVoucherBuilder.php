<?php

namespace App\Services\Accounting;

use App\Models\Account\AccountHeadMapping;
use App\Models\Client;

/**
 * Lines of a receipt voucher (RV) for a premium collection:
 *
 *  - Dr the deposit bank's ledger, one line per payment (method / cheque in the narration)
 *  - Dr Client Deposit for any deposit adjusted (tagged to the client)
 *  - Cr Party Account for the invoice total (tagged to the client)
 *  - Miscellaneous Income for the rounding difference: Cr when more was received,
 *    Dr when less
 *
 * Pure: no database. Fails, listing every reason, when a needed ledger head is missing
 * or the lines don't balance.
 */
class ReceiptVoucherBuilder
{
    public const COMPONENT_BANK = 'deposit_bank';

    /**
     * @param  list<array{method: string, amount: float|string, cheque_number?: ?string, bank?: ?string, bank_account_number?: ?string}>  $payments
     * @param  iterable<AccountHeadMapping>  $mappings  active collection rows for the class and all classes
     * @return list<VoucherLine>
     */
    public static function lines(
        float $invoiceTotal,
        array $payments,
        float $depositAdjusted,
        ?int $bankLedgerId,
        ?int $clientId,
        iterable $mappings,
        ?int $departmentId,
        ?string $className = null,
    ): array {
        $heads = PremiumVoucherBuilder::resolveHeads($mappings, AccountHeadMapping::VOUCHER_COLLECTION, $departmentId);
        $definitions = AccountHeadMapping::COMPONENTS[AccountHeadMapping::VOUCHER_COLLECTION];
        $problems = [];
        $lines = [];

        $paid = 0.0;
        foreach ($payments as $payment) {
            $amount = round((float) $payment['amount'], 2);
            if ($amount <= 0) {
                continue;
            }
            $paid += $amount;
            if (!$bankLedgerId) {
                continue; // reported once below
            }
            $lines[] = new VoucherLine(self::COMPONENT_BANK, $bankLedgerId, $amount, 0.0, self::paymentNarration($payment));
        }
        if ($paid > 0 && !$bankLedgerId) {
            $problems[] = 'The deposit bank account has no ledger head.';
        }

        $received = round($paid + $depositAdjusted, 2);
        $amounts = [
            'client_deposit' => round($depositAdjusted, 2),
            'party_receivable' => round($invoiceTotal, 2),
            'misc_income' => round($received - $invoiceTotal, 2),
        ];

        foreach ($amounts as $component => $amount) {
            if ($amount == 0.0) {
                continue;
            }
            $definition = $definitions[$component];
            $head = $heads[$component] ?? null;
            if (!$head) {
                $problems[] = "No ledger head for {$definition['label']}"
                    .($className ? " in {$className}" : '')
                    .' (Accounting → Voucher Head Mapping, Receipt Voucher).';
                continue;
            }
            if ($definition['party_role'] === AccountHeadMapping::PARTY_CLIENT && !$clientId) {
                $problems[] = "{$definition['label']} needs a customer, but the collection has none.";
                continue;
            }

            $debitSide = (($definition['side'] === AccountHeadMapping::SIDE_DEBIT) xor ($amount < 0));
            $value = abs($amount);
            $party = $definition['party_role'] === AccountHeadMapping::PARTY_CLIENT;
            $lines[] = new VoucherLine(
                component: $component,
                chartOfAccountId: (int) $head->chart_of_account_id,
                debit: $debitSide ? $value : 0.0,
                credit: $debitSide ? 0.0 : $value,
                narration: $definition['label'],
                partyType: $party ? Client::class : null,
                partyId: $party ? $clientId : null,
            );
        }

        if (!$problems) {
            $debit = round(array_sum(array_map(fn (VoucherLine $l) => $l->debit, $lines)), 2);
            $credit = round(array_sum(array_map(fn (VoucherLine $l) => $l->credit, $lines)), 2);
            if ($debit !== $credit) {
                $problems[] = sprintf('The receipt voucher does not balance: debit %.2f, credit %.2f.', $debit, $credit);
            }
        }

        if ($problems) {
            throw new PolicyVoucherException($problems);
        }

        return $lines;
    }

    private static function paymentNarration(array $payment): string
    {
        $parts = [trim((string) ($payment['method'] ?? 'Payment'))];
        if (!empty($payment['cheque_number'])) {
            $parts[] = 'no. '.$payment['cheque_number'];
        }
        $bank = trim(implode(' ', array_filter([$payment['bank'] ?? null, $payment['bank_account_number'] ?? null])));
        if ($bank !== '') {
            $parts[] = "({$bank})";
        }

        return mb_substr(implode(' ', $parts), 0, 255);
    }
}
