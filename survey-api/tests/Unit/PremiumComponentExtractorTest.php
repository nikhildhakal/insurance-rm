<?php

namespace Tests\Unit;

use App\Services\Accounting\PremiumComponentExtractor;
use App\Services\Accounting\PolicyVoucherException;
use PHPUnit\Framework\TestCase;

class PremiumComponentExtractorTest extends TestCase
{
    /** The accountants' sample premium voucher: 19,786.50 receivable. */
    private function sheetSummary(): array
    {
        return [
            'dynamic_rows' => [
                ['source_field_id' => 'basic', 'premium_amount' => 10000, 'category' => 'premium', 'commissionable' => true],
                ['source_field_id' => 'tp', 'premium_amount' => 4000, 'category' => 'third_party', 'commissionable' => false],
                ['source_field_id' => 'rsd', 'premium_amount' => 3000, 'category' => 'rsd_md_st', 'commissionable' => false],
                ['source_field_id' => 'pa', 'premium_amount' => 500, 'category' => 'pa', 'commissionable' => false],
                ['source_field_id' => 'transfer', 'premium_amount' => 50, 'category' => 'other_income', 'commissionable' => false],
                // Display-only subtotal: no category, not posted.
                ['source_field_id' => 'subtotal', 'premium_amount' => 17000, 'category' => null, 'commissionable' => false],
            ],
            'vat' => ['amount' => 2216.50],
            'stamp_duty' => ['amount' => 20],
            'total' => ['amount' => 19786.50],
        ];
    }

    public function test_sheet_example_matches_the_sample_voucher(): void
    {
        $result = PremiumComponentExtractor::calculate($this->sheetSummary(), [], ['commission' => 5, 'tds' => 20]);

        $this->assertSame([
            'party_receivable' => 19786.5,
            'premium' => 10000.0,
            'third_party' => 4000.0,
            'rsd_md_st' => 3000.0,
            'pa' => 500.0,
            'other_income' => 50.0,
            'vat' => 2216.5,
            'stamp_duty' => 20.0,
            'agency_commission' => 500.0,
            'tds_on_commission' => 100.0,
            'agent_payable' => 400.0,
        ], $result->amounts);
        $this->assertSame(10000.0, $result->commissionBase);
        $this->assertSame(0.0, $result->imbalance());
    }

    public function test_no_agent_means_no_commission_lines(): void
    {
        $result = PremiumComponentExtractor::calculate($this->sheetSummary());

        $this->assertSame(0.0, $result->amount('agency_commission'));
        $this->assertSame(0.0, $result->amount('tds_on_commission'));
        $this->assertSame(0.0, $result->amount('agent_payable'));
        $this->assertSame(0.0, $result->imbalance());
    }

    public function test_untagged_rows_that_leave_a_gap_are_reported(): void
    {
        $summary = $this->sheetSummary();
        $summary['dynamic_rows'][1]['category'] = null; // third party not tagged

        try {
            PremiumComponentExtractor::calculate($summary);
            $this->fail('Expected the missing category to be reported.');
        } catch (PolicyVoucherException $e) {
            $this->assertStringContainsString('come to 15786.50, but the policy total is 19786.50 (difference 4000.00)', $e->getMessage());
        }
    }

    public function test_rows_saved_before_categories_use_product_settings(): void
    {
        $summary = $this->sheetSummary();
        foreach ($summary['dynamic_rows'] as &$row) {
            unset($row['category'], $row['commissionable']);
        }
        $settings = [
            'basic' => ['category' => 'premium', 'commissionable' => true],
            'tp' => ['category' => 'third_party', 'commissionable' => false],
            'rsd' => ['category' => 'rsd_md_st', 'commissionable' => true],
            'pa' => ['category' => 'pa', 'commissionable' => false],
            'transfer' => ['category' => 'other_income', 'commissionable' => false],
        ];

        $result = PremiumComponentExtractor::calculate($summary, $settings, ['commission' => 5, 'tds' => 20]);

        $this->assertSame(13000.0, $result->commissionBase);
        $this->assertSame(650.0, $result->amount('agency_commission'));
        $this->assertSame(0.0, $result->imbalance());
    }

    public function test_age_wise_premium_counts_as_premium(): void
    {
        $summary = [
            'dynamic_rows' => [['source_field_id' => 'base', 'premium_amount' => 100, 'category' => 'premium', 'commissionable' => true]],
            'age_group_rows' => [['premium_amount' => 210], ['premium_amount' => 0, 'unmatched' => true]],
            'vat' => ['amount' => 40.30],
            'stamp_duty' => ['amount' => 10],
            'total' => ['amount' => 360.30],
        ];

        $result = PremiumComponentExtractor::calculate($summary, [], ['commission' => 10, 'tds' => 15]);

        $this->assertSame(310.0, $result->amount('premium'));
        $this->assertSame(31.0, $result->amount('agency_commission'));
        $this->assertSame(4.65, $result->amount('tds_on_commission'));
        $this->assertSame(26.35, $result->amount('agent_payable'));
        $this->assertSame(0.0, $result->imbalance());
    }

    public function test_untagged_summary_posts_total_premium_as_premium(): void
    {
        $summary = [
            'dynamic_rows' => [['source_field_id' => 'rate_row', 'premium_amount' => 3000]],
            'age_group_rows' => [['premium_amount' => 300]],
            'premium_total' => ['amount' => 3300],
            'vat' => ['amount' => 0],
            'stamp_duty' => ['amount' => 20],
            'total' => ['amount' => 3320],
        ];

        $result = PremiumComponentExtractor::calculate($summary, [], ['commission' => 5, 'tds' => 15]);

        $this->assertSame(3300.0, $result->amount('premium'));
        $this->assertSame(165.0, $result->amount('agency_commission'));
        $this->assertSame(0.0, $result->imbalance());
    }

    public function test_missing_summary_is_reported(): void
    {
        $this->expectException(PolicyVoucherException::class);
        $this->expectExceptionMessage('no saved premium summary');

        PremiumComponentExtractor::calculate([]);
    }

    public function test_endorsements_carry_no_stamp_duty(): void
    {
        $summary = [
            'dynamic_rows' => [['source_field_id' => 'transfer', 'premium_amount' => 50, 'category' => 'other_income']],
            'vat' => ['amount' => 6.5],
            'stamp_duty' => ['amount' => 20],
            'total' => ['amount' => 76.5],
        ];

        $endorsement = PremiumComponentExtractor::calculate($summary, endorsement: true);
        $policy = PremiumComponentExtractor::calculate($summary);

        $this->assertSame([0.0, 56.5], [$endorsement->amount('stamp_duty'), $endorsement->amount('party_receivable')]);
        $this->assertSame([20.0, 76.5], [$policy->amount('stamp_duty'), $policy->amount('party_receivable')]);
        $this->assertSame(0.0, $endorsement->imbalance());
    }
}
