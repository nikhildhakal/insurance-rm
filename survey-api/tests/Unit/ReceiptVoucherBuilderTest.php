<?php

namespace Tests\Unit;

use App\Models\Account\AccountHeadMapping;
use App\Models\Client;
use App\Services\Accounting\PolicyVoucherException;
use App\Services\Accounting\ReceiptVoucherBuilder;
use App\Services\Accounting\VoucherLine;
use PHPUnit\Framework\TestCase;

class ReceiptVoucherBuilderTest extends TestCase
{
    private const BANK = 50;

    private const RECEIVABLE = 101;

    private const DEPOSIT = 102;

    private const MISC = 103;

    private function mappings(): array
    {
        $row = fn (string $component, int $head) => new AccountHeadMapping([
            'voucher_type' => 'collection', 'component' => $component, 'department_id' => null,
            'chart_of_account_id' => $head, 'is_active' => true,
        ]);

        return [$row('party_receivable', self::RECEIVABLE), $row('client_deposit', self::DEPOSIT), $row('misc_income', self::MISC)];
    }

    /** @param list<VoucherLine> $lines */
    private function summary(array $lines): array
    {
        return array_map(fn (VoucherLine $l) => [$l->component, $l->chartOfAccountId, $l->debit, $l->credit, $l->narration], $lines);
    }

    public function test_split_payment_with_deposit_and_rounding_gain(): void
    {
        $lines = ReceiptVoucherBuilder::lines(
            invoiceTotal: 19786.50,
            payments: [
                ['method' => 'Cash', 'amount' => '5000'],
                ['method' => 'Cheque', 'amount' => '10000', 'cheque_number' => '000123', 'bank' => 'NIC Asia', 'bank_account_number' => '0101'],
            ],
            depositAdjusted: 4790.0,
            bankLedgerId: self::BANK,
            clientId: 7,
            mappings: $this->mappings(),
            departmentId: 1,
        );

        $this->assertSame([
            ['deposit_bank', self::BANK, 5000.0, 0.0, 'Cash'],
            ['deposit_bank', self::BANK, 10000.0, 0.0, 'Cheque no. 000123 (NIC Asia 0101)'],
            ['client_deposit', self::DEPOSIT, 4790.0, 0.0, 'Customer Deposit (adjusted)'],
            ['party_receivable', self::RECEIVABLE, 0.0, 19786.5, 'Party Account (receipt)'],
            ['misc_income', self::MISC, 0.0, 3.5, 'Miscellaneous Income (rounding)'],
        ], $this->summary($lines));
        $this->assertSame([Client::class, 7], [$lines[2]->partyType, $lines[2]->partyId]);
        $this->assertSame([Client::class, 7], [$lines[3]->partyType, $lines[3]->partyId]);
        $this->assertNull($lines[0]->partyType);
    }

    public function test_short_receipt_debits_the_rounding_difference(): void
    {
        $lines = ReceiptVoucherBuilder::lines(1004.0, [['method' => 'Bank Advice', 'amount' => 1000]], 0.0, self::BANK, 7, $this->mappings(), 1);

        $this->assertSame([
            ['deposit_bank', self::BANK, 1000.0, 0.0, 'Bank Advice'],
            ['party_receivable', self::RECEIVABLE, 0.0, 1004.0, 'Party Account (receipt)'],
            ['misc_income', self::MISC, 4.0, 0.0, 'Miscellaneous Income (rounding)'],
        ], $this->summary($lines));
    }

    public function test_exact_receipt_from_deposit_only(): void
    {
        $lines = ReceiptVoucherBuilder::lines(1130.0, [], 1130.0, null, 7, $this->mappings(), 1);

        $this->assertSame([
            ['client_deposit', self::DEPOSIT, 1130.0, 0.0, 'Customer Deposit (adjusted)'],
            ['party_receivable', self::RECEIVABLE, 0.0, 1130.0, 'Party Account (receipt)'],
        ], $this->summary($lines));
    }

    public function test_missing_bank_ledger_and_heads_are_all_reported(): void
    {
        try {
            ReceiptVoucherBuilder::lines(1003.0, [['method' => 'eSewa', 'amount' => 1000]], 0.0, null, 7, [], 1, 'Motor Insurance');
            $this->fail('Expected problems to be reported.');
        } catch (PolicyVoucherException $e) {
            $this->assertSame([
                'The deposit bank account has no ledger head.',
                'No ledger head for Party Account (receipt) in Motor Insurance (Accounting → Voucher Head Mapping, Receipt Voucher).',
                'No ledger head for Miscellaneous Income (rounding) in Motor Insurance (Accounting → Voucher Head Mapping, Receipt Voucher).',
            ], $e->problems);
        }
    }
}
