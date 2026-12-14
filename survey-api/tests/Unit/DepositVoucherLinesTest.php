<?php

namespace Tests\Unit;

use App\Models\Account\AccountHeadMapping;
use App\Models\Client;
use App\Services\Accounting\DepositVoucherPoster;
use App\Services\Accounting\PolicyVoucherException;
use App\Services\Accounting\VoucherLine;
use PHPUnit\Framework\TestCase;

class DepositVoucherLinesTest extends TestCase
{
    private function mappings(?int $department = null): array
    {
        return [new AccountHeadMapping([
            'voucher_type' => 'collection', 'component' => 'client_deposit', 'department_id' => $department,
            'chart_of_account_id' => 102, 'is_active' => true,
        ])];
    }

    /** @param list<VoucherLine> $lines */
    private function summary(array $lines): array
    {
        return array_map(fn (VoucherLine $l) => [$l->chartOfAccountId, $l->debit, $l->credit, $l->narration, $l->partyType, $l->partyId], $lines);
    }

    public function test_deposit_taken_debits_the_bank_and_credits_the_client(): void
    {
        $lines = DepositVoucherPoster::lines(false, 10000, 50, 7, $this->mappings(), 'Cheque no. 55 (NIC 01)');

        $this->assertSame([
            [50, 10000.0, 0.0, 'Cheque no. 55 (NIC 01)', null, null],
            [102, 0.0, 10000.0, 'Customer Deposit (received)', Client::class, 7],
        ], $this->summary($lines));
    }

    public function test_refund_debits_the_client_and_credits_the_bank(): void
    {
        $lines = DepositVoucherPoster::lines(true, 2500.5, 50, 7, $this->mappings(), 'Deposit refund');

        $this->assertSame([
            [102, 2500.5, 0.0, 'Customer Deposit (refunded)', Client::class, 7],
            [50, 0.0, 2500.5, 'Deposit refund', null, null],
        ], $this->summary($lines));
    }

    public function test_only_the_all_classes_deposit_head_is_used(): void
    {
        $this->expectException(PolicyVoucherException::class);
        $this->expectExceptionMessage('No ledger head for Customer Deposit');

        DepositVoucherPoster::lines(false, 100, 50, 7, $this->mappings(department: 1), 'Cash');
    }

    public function test_every_problem_is_reported(): void
    {
        try {
            DepositVoucherPoster::lines(false, 0, null, 7, [], 'Cash');
            $this->fail('Expected problems.');
        } catch (PolicyVoucherException $e) {
            $this->assertCount(3, $e->problems);
        }
    }
}
