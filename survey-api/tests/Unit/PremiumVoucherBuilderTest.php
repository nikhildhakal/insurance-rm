<?php

namespace Tests\Unit;

use App\Models\Account\AccountHeadMapping;
use App\Models\Client;
use App\Models\User;
use App\Services\Accounting\PolicyVoucherException;
use App\Services\Accounting\PremiumComponentExtractor;
use App\Services\Accounting\PremiumComponents;
use App\Services\Accounting\PremiumVoucherBuilder;
use App\Services\Accounting\VoucherLine;
use PHPUnit\Framework\TestCase;

class PremiumVoucherBuilderTest extends TestCase
{
    private const MOTOR = 1;

    private const PROPERTY = 2;

    /** Ledger head ids, standing in for the seeded codes. */
    private const HEADS = [
        'party_receivable' => 101, 'vat' => 102, 'stamp_duty' => 103, 'agent_payable' => 104,
        'other_income' => 105, 'premium' => 201, 'third_party' => 202, 'rsd_md_st' => 203, 'pa' => 204,
        'agency_commission' => 205, 'tds_on_commission' => 206,
    ];

    /** All-class rows plus Motor's own rows, like the default seeder. */
    private function mappings(): array
    {
        $row = fn (string $component, ?int $department, int $head) => new AccountHeadMapping([
            'voucher_type' => 'premium', 'component' => $component, 'department_id' => $department,
            'chart_of_account_id' => $head, 'is_active' => true,
        ]);

        $rows = [];
        foreach (['party_receivable', 'vat', 'stamp_duty', 'agent_payable', 'other_income'] as $component) {
            $rows[] = $row($component, null, self::HEADS[$component]);
        }
        foreach (['premium', 'third_party', 'rsd_md_st', 'pa', 'agency_commission', 'tds_on_commission'] as $component) {
            $rows[] = $row($component, self::MOTOR, self::HEADS[$component]);
        }

        return $rows;
    }

    private function sheetComponents(): PremiumComponents
    {
        return PremiumComponentExtractor::calculate([
            'dynamic_rows' => [
                ['source_field_id' => 'basic', 'premium_amount' => 10000, 'category' => 'premium', 'commissionable' => true],
                ['source_field_id' => 'tp', 'premium_amount' => 4000, 'category' => 'third_party', 'commissionable' => false],
                ['source_field_id' => 'rsd', 'premium_amount' => 3000, 'category' => 'rsd_md_st', 'commissionable' => false],
                ['source_field_id' => 'pa', 'premium_amount' => 500, 'category' => 'pa', 'commissionable' => false],
                ['source_field_id' => 'transfer', 'premium_amount' => 50, 'category' => 'other_income', 'commissionable' => false],
            ],
            'vat' => ['amount' => 2216.50],
            'stamp_duty' => ['amount' => 20],
            'total' => ['amount' => 19786.50],
        ], [], ['commission' => 5, 'tds' => 20]);
    }

    /** @param list<VoucherLine> $lines */
    private function summary(array $lines): array
    {
        return array_map(fn (VoucherLine $l) => [$l->component, $l->chartOfAccountId, $l->debit, $l->credit], $lines);
    }

    public function test_sheet_example_builds_the_sample_voucher(): void
    {
        $lines = PremiumVoucherBuilder::lines($this->sheetComponents(), $this->mappings(), self::MOTOR, 7, 42);

        $this->assertSame([
            ['party_receivable', 101, 19786.5, 0.0],
            ['premium', 201, 0.0, 10000.0],
            ['third_party', 202, 0.0, 4000.0],
            ['rsd_md_st', 203, 0.0, 3000.0],
            ['pa', 204, 0.0, 500.0],
            ['other_income', 105, 0.0, 50.0],
            ['vat', 102, 0.0, 2216.5],
            ['stamp_duty', 103, 0.0, 20.0],
            ['agency_commission', 205, 500.0, 0.0],
            ['tds_on_commission', 206, 0.0, 100.0],
            ['agent_payable', 104, 0.0, 400.0],
        ], $this->summary($lines));

        $this->assertSame([Client::class, 7], [$lines[0]->partyType, $lines[0]->partyId]);
        $this->assertSame([User::class, 42], [$lines[10]->partyType, $lines[10]->partyId]);
        $this->assertNull($lines[1]->partyType);
        $this->assertSame('Party Account (total receivable)', $lines[0]->narration);
    }

    public function test_class_row_wins_over_all_classes_row(): void
    {
        $mappings = $this->mappings();
        $mappings[] = new AccountHeadMapping(['voucher_type' => 'premium', 'component' => 'premium', 'department_id' => null, 'chart_of_account_id' => 999, 'is_active' => true]);

        $lines = PremiumVoucherBuilder::lines($this->sheetComponents(), $mappings, self::MOTOR, 7, 42);

        $this->assertSame(201, $lines[1]->chartOfAccountId);
    }

    public function test_reverse_swaps_every_side_for_refunds(): void
    {
        $lines = PremiumVoucherBuilder::lines($this->sheetComponents(), $this->mappings(), self::MOTOR, 7, 42, reverse: true);

        $this->assertSame([0.0, 19786.5], [$lines[0]->debit, $lines[0]->credit]);
        $this->assertSame([10000.0, 0.0], [$lines[1]->debit, $lines[1]->credit]);
        $this->assertSame([0.0, 500.0], [$lines[8]->debit, $lines[8]->credit]);
    }

    public function test_negative_amounts_post_on_the_opposite_side(): void
    {
        $components = new PremiumComponents(
            ['party_receivable' => -113.0, 'premium' => -100.0, 'vat' => -13.0],
            -100.0, 0.0, 0.0,
        );

        $lines = PremiumVoucherBuilder::lines($components, $this->mappings(), self::MOTOR, 7, null);

        $this->assertSame([
            ['party_receivable', 101, 0.0, 113.0],
            ['premium', 201, 100.0, 0.0],
            ['vat', 102, 13.0, 0.0],
        ], $this->summary($lines));
    }

    public function test_zero_lines_are_skipped_and_no_agent_is_fine_without_commission(): void
    {
        $components = PremiumComponentExtractor::calculate([
            'dynamic_rows' => [['source_field_id' => 'basic', 'premium_amount' => 1000, 'category' => 'premium']],
            'vat' => ['amount' => 130], 'stamp_duty' => ['amount' => 0], 'total' => ['amount' => 1130],
        ]);

        $lines = PremiumVoucherBuilder::lines($components, $this->mappings(), self::MOTOR, 7, null);

        $this->assertSame(['party_receivable', 'premium', 'vat'], array_map(fn ($l) => $l->component, $lines));
    }

    public function test_missing_heads_are_all_reported_with_the_class(): void
    {
        try {
            PremiumVoucherBuilder::lines($this->sheetComponents(), $this->mappings(), self::PROPERTY, 7, 42, className: 'Property Insurance');
            $this->fail('Expected missing heads to be reported.');
        } catch (PolicyVoucherException $e) {
            $this->assertCount(6, $e->problems);
            $this->assertSame('No ledger head for Premium Income in Property Insurance (Accounting → Voucher Head Mapping).', $e->problems[0]);
        }
    }

    public function test_inactive_rows_are_ignored(): void
    {
        $mappings = $this->mappings();
        $mappings[1]->is_active = false; // vat

        $this->expectException(PolicyVoucherException::class);
        $this->expectExceptionMessage('No ledger head for VAT Payable');

        PremiumVoucherBuilder::lines($this->sheetComponents(), $mappings, self::MOTOR, 7, 42);
    }

    public function test_party_line_without_a_client_is_reported(): void
    {
        $this->expectException(PolicyVoucherException::class);
        $this->expectExceptionMessage('Party Account (total receivable) needs a customer');

        PremiumVoucherBuilder::lines($this->sheetComponents(), $this->mappings(), self::MOTOR, null, 42);
    }

    public function test_unbalanced_components_are_refused(): void
    {
        $components = new PremiumComponents(['party_receivable' => 100.0, 'premium' => 90.0], 90.0, 0.0, 0.0);

        $this->expectException(PolicyVoucherException::class);
        $this->expectExceptionMessage('debit 100.00, credit 90.00');

        PremiumVoucherBuilder::lines($components, $this->mappings(), self::MOTOR, 7, null);
    }

    /** The accountants' refund/cancellation sheet: 11,300 refunded to the party. */
    private function refundSummary(float $sign = 1): array
    {
        return [
            'dynamic_rows' => [
                ['source_field_id' => 'basic', 'premium_amount' => 5000 * $sign, 'category' => 'premium', 'commissionable' => true],
                ['source_field_id' => 'tp', 'premium_amount' => 3000 * $sign, 'category' => 'third_party', 'commissionable' => false],
                ['source_field_id' => 'rsd', 'premium_amount' => 2000 * $sign, 'category' => 'rsd_md_st', 'commissionable' => false],
            ],
            'vat' => ['amount' => 1300 * $sign],
            'stamp_duty' => ['amount' => 20], // ignored: endorsements carry no stamp duty
            'total' => ['amount' => 11300 * $sign + 20],
        ];
    }

    public function test_refund_sheet_example_reverses_every_side(): void
    {
        $components = PremiumComponentExtractor::calculate($this->refundSummary(), [], ['commission' => 5, 'tds' => 20], endorsement: true);
        $lines = PremiumVoucherBuilder::lines($components, $this->mappings(), self::MOTOR, 7, 42, reverse: true);

        $this->assertSame([
            ['party_receivable', 101, 0.0, 11300.0],
            ['premium', 201, 5000.0, 0.0],
            ['third_party', 202, 3000.0, 0.0],
            ['rsd_md_st', 203, 2000.0, 0.0],
            ['vat', 102, 1300.0, 0.0],
            ['agency_commission', 205, 0.0, 250.0],
            ['tds_on_commission', 206, 50.0, 0.0],
            ['agent_payable', 104, 200.0, 0.0],
        ], $this->summary($lines));
        $this->assertSame(11550.0, array_sum(array_map(fn ($l) => $l->debit, $lines)));
        $this->assertSame(11550.0, array_sum(array_map(fn ($l) => $l->credit, $lines)));
    }

    public function test_refund_stored_as_negative_amounts_gives_the_same_voucher(): void
    {
        $summary = $this->refundSummary(-1);
        $summary['total']['amount'] = -11300 + 20;
        $components = PremiumComponentExtractor::calculate($summary, [], ['commission' => 5, 'tds' => 20], endorsement: true);
        $positive = PremiumComponentExtractor::calculate($this->refundSummary(), [], ['commission' => 5, 'tds' => 20], endorsement: true);

        // refundForPolicy() reverses only when the party amount is positive.
        $this->assertSame(
            $this->summary(PremiumVoucherBuilder::lines($positive, $this->mappings(), self::MOTOR, 7, 42, reverse: true)),
            $this->summary(PremiumVoucherBuilder::lines($components, $this->mappings(), self::MOTOR, 7, 42, reverse: false)),
        );
    }
}
