<?php

namespace Tests\Unit;

use App\Models\Client;
use App\Services\Accounting\PolicyVoucherException;
use App\Services\Accounting\RefundPaymentPoster;
use PHPUnit\Framework\TestCase;

class RefundPaymentLinesTest extends TestCase
{
    public function test_pays_the_customer_from_the_bank(): void
    {
        // The refund sheet: customer credited 11,550 on the refund voucher.
        $lines = RefundPaymentPoster::lines([['chart_of_account_id' => 30, 'amount' => 11550.0]], 4, 119, 'Refund paid');

        $this->assertCount(2, $lines);
        [$party, $bank] = $lines;
        $this->assertSame([30, 11550.0, 0.0, Client::class, 119], [$party->chartOfAccountId, $party->debit, $party->credit, $party->partyType, $party->partyId]);
        $this->assertSame([4, 0.0, 11550.0, null], [$bank->chartOfAccountId, $bank->debit, $bank->credit, $bank->partyType]);
    }

    public function test_nothing_owed_posts_nothing(): void
    {
        $this->assertSame([], RefundPaymentPoster::lines([['chart_of_account_id' => 30, 'amount' => 0.0]], 4, 119, 'x'));
        $this->assertSame([], RefundPaymentPoster::lines([['chart_of_account_id' => 30, 'amount' => -50.0]], null, 119, 'x'));
        $this->assertSame([], RefundPaymentPoster::lines([], 4, 119, 'x'));
    }

    public function test_bank_without_ledger_is_reported(): void
    {
        $this->expectException(PolicyVoucherException::class);
        $this->expectExceptionMessage('no ledger head');

        RefundPaymentPoster::lines([['chart_of_account_id' => 30, 'amount' => 100.0]], null, 119, 'x');
    }
}
