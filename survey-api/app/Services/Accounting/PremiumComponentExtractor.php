<?php

namespace App\Services\Accounting;

use App\Models\Account\AccountHeadMapping;
use App\Models\CommissionTdsSetting;
use App\Models\FiscalYear;
use App\Models\Policy;
use App\Models\Product;
use App\Models\SiteSetting;

/**
 * Works out what a policy's premium voucher posts, from its saved premium summary:
 *
 *  - each summary row tagged with a premium category (Summary settings) credits that
 *    category; untagged rows are display only (subtotals etc.) and are not posted
 *  - age-wise premium rows count as Premium
 *  - when no row is tagged, the Total Premium line is posted as Premium
 *  - VAT and stamp duty come from the summary; the party is debited the summary total.
 *    Endorsements carry no stamp duty: it is set to 0 and left out of the total
 *  - agency commission = commission % of the rows marked Commission; TDS = TDS % of
 *    the commission; the agent is credited the rest. Rates come from Commission/TDS
 *    settings for the policy's fiscal year, class and the agent's agency type
 *
 * Fails, listing every reason, when the tagged rows don't add up to the total.
 */
class PremiumComponentExtractor
{
    private const TOLERANCE = 0.01;

    public function forPolicy(Policy $policy): PremiumComponents
    {
        $summary = $this->summaryForPolicy($policy);
        $problems = [];

        $rates = null;
        if ($policy->agent_id) {
            [$rates, $rateProblem] = $this->commissionRates($policy);
            if ($rateProblem) {
                $problems[] = $rateProblem;
            }
        }

        try {
            $components = self::calculate($summary, $this->rowSettings($policy), $rates, $policy->isStampExempt());
        } catch (PolicyVoucherException $e) {
            throw new PolicyVoucherException([...$problems, ...$e->problems]);
        }

        if ($problems) {
            throw new PolicyVoucherException($problems);
        }

        return $components;
    }

    /** Inward policies predate the normal saved premium-summary flow. */
    public function summaryForPolicy(Policy $policy): array
    {
        $summary = is_array($policy->policy_summary) ? $policy->policy_summary : [];
        $inward = in_array((string) $policy->document_type, ['inward', '51', '52', '53', '54', '55', '56'], true);

        if (!$inward || isset($summary['total']['amount'])) {
            return $summary;
        }

        $data = is_array($policy->policy_data) ? $policy->policy_data : [];
        $premium = round((float) ($summary['premium_total']['amount'] ?? $data['our_share_premium'] ?? 0), 2);
        $vat = round($premium * 13 / 100, 2);
        $stamp = (float) (SiteSetting::query()
            ->where('section', 'company')->where('key', 'default_stamp_duty')
            ->value('value_number') ?? 0);

        return [
            'premium_total' => ['amount' => $premium],
            'vat' => ['amount' => $vat],
            'stamp_duty' => ['amount' => $stamp],
            'total' => ['amount' => round($premium + $vat + $stamp, 2)],
        ];
    }

    /**
     * Pure calculation, no database.
     *
     * @param  array  $summary  policies.policy_summary
     * @param  array<string, array{category: ?string, commissionable: bool}>  $rowSettings
     *         product Summary settings by source_field_id, for rows saved before
     *         categories were copied onto the summary
     * @param  array{commission: float, tds: float}|null  $rates  null = no agent, no commission
     * @param  bool  $endorsement  endorsements carry no stamp duty
     */
    public static function calculate(array $summary, array $rowSettings = [], ?array $rates = null, bool $endorsement = false): PremiumComponents
    {
        $problems = [];
        if (!isset($summary['total']['amount'])) {
            throw new PolicyVoucherException(['The policy has no saved premium summary.']);
        }

        $categories = array_fill_keys(array_keys(AccountHeadMapping::PREMIUM_CATEGORIES), 0.0);
        $commissionBase = 0.0;
        $tagged = false;

        foreach ($summary['dynamic_rows'] ?? [] as $row) {
            $source = (string) ($row['source_field_id'] ?? '');
            $setting = $rowSettings[$source] ?? [];
            $category = array_key_exists('category', $row) ? $row['category'] : ($setting['category'] ?? null);
            if (!$category) {
                continue; // display-only row
            }
            if (!array_key_exists($category, $categories)) {
                $problems[] = "Summary row '{$source}' has an unknown category '{$category}'.";
                continue;
            }

            $tagged = true;
            $amount = (float) ($row['premium_amount'] ?? 0);
            $categories[$category] += $amount;

            $commissionable = array_key_exists('commissionable', $row)
                ? (bool) $row['commissionable']
                : (bool) ($setting['commissionable'] ?? $category === AccountHeadMapping::COMPONENT_PREMIUM);
            if ($commissionable) {
                $commissionBase += $amount;
            }
        }

        if ($tagged) {
            $ageGroupPremium = array_sum(array_map(
                fn ($row) => (float) ($row['premium_amount'] ?? 0),
                $summary['age_group_rows'] ?? [],
            ));
            $categories[AccountHeadMapping::COMPONENT_PREMIUM] += $ageGroupPremium;
            $commissionBase += $ageGroupPremium;
        } else {
            // No row tagged (simple products): the Total Premium line is the premium.
            // It already includes any age-wise premium.
            $premiumTotal = (float) ($summary['premium_total']['amount'] ?? 0);
            $categories[AccountHeadMapping::COMPONENT_PREMIUM] = $premiumTotal;
            $commissionBase = $premiumTotal;
        }

        $vat = round((float) ($summary['vat']['amount'] ?? 0), 2);
        $stamp = round((float) ($summary['stamp_duty']['amount'] ?? 0), 2);
        $total = round((float) $summary['total']['amount'], 2);
        if ($endorsement) {
            // No stamp duty on endorsements (incl. refunds / cancellations): leave it out of the total.
            $total = round($total - $stamp, 2);
            $stamp = 0.0;
        }
        $categories = array_map(fn ($amount) => round($amount, 2), $categories);

        $taggedTotal = round(array_sum($categories) + $vat + $stamp, 2);
        if (abs($taggedTotal - $total) > self::TOLERANCE) {
            $problems[] = sprintf(
                'Summary rows with a category plus VAT and stamp come to %s, but the policy total is %s (difference %s). '
                .'Check the premium categories in Summary settings.',
                number_format($taggedTotal, 2, '.', ''),
                number_format($total, 2, '.', ''),
                number_format($total - $taggedTotal, 2, '.', ''),
            );
        }

        if ($problems) {
            throw new PolicyVoucherException($problems);
        }

        $commissionRate = (float) ($rates['commission'] ?? 0);
        $tdsRate = (float) ($rates['tds'] ?? 0);
        $commission = $rates ? round($commissionBase * $commissionRate / 100, 2) : 0.0;
        $tds = round($commission * $tdsRate / 100, 2);

        return new PremiumComponents(
            amounts: [
                'party_receivable' => $total,
                ...$categories,
                'vat' => $vat,
                'stamp_duty' => $stamp,
                'agency_commission' => $commission,
                'tds_on_commission' => $tds,
                'agent_payable' => round($commission - $tds, 2),
            ],
            commissionBase: round($commissionBase, 2),
            commissionRate: $commissionRate,
            tdsRate: $tdsRate,
        );
    }

    /** @return array<string, array{category: ?string, commissionable: bool}> */
    private function rowSettings(Policy $policy): array
    {
        $settings = Product::query()->whereKey($policy->product_id)->value('summary_settings');
        $settings = is_string($settings) ? json_decode($settings, true) : $settings;

        $rows = [];
        foreach ($settings['dynamic_rows'] ?? [] as $row) {
            $category = $row['category'] ?? null;
            $rows[(string) ($row['source_field_id'] ?? '')] = [
                'category' => $category,
                'commissionable' => (bool) ($row['commissionable'] ?? $category === AccountHeadMapping::COMPONENT_PREMIUM),
            ];
        }

        return $rows;
    }

    /**
     * Commission and TDS % for the policy's fiscal year, class and agent's agency type.
     *
     * @return array{0: array{commission: float, tds: float}|null, 1: ?string} [rates, problem]
     */
    public function commissionRates(Policy $policy): array
    {
        $fiscalYear = FiscalYear::query()->whereKey($policy->fiscal_year_id)->value('fiscal_year');
        if (!$fiscalYear) {
            return [null, 'The policy has no fiscal year, so its commission rate is unknown.'];
        }

        $settings = CommissionTdsSetting::query()
            ->where('fiscal_year', $fiscalYear)
            ->where('department_id', $policy->department_id)
            ->get();
        if ($settings->isEmpty()) {
            return [null, "No Commission/TDS setting for fiscal year {$fiscalYear} and this class."];
        }

        // Agents → Type of Agency on the policy's agent user.
        $agencyType = $policy->agent?->agencyType();
        if ($agencyType) {
            $setting = $settings->firstWhere('agency_type', $agencyType);
            if (!$setting) {
                return [null, "No Commission/TDS setting for fiscal year {$fiscalYear}, this class and agency type {$agencyType}."];
            }
        } else {
            $distinct = $settings->unique(fn ($s) => (float) $s->commission_percentage.'|'.(float) $s->commission_tax_percentage);
            if ($distinct->count() > 1) {
                $name = $policy->agent?->name ?? 'The agent';
                return [null, "{$name} has no Type of Agency (Agents screen), and the Commission/TDS rates for fiscal year {$fiscalYear} differ by agency type."];
            }
            $setting = $settings->first();
        }

        return [[
            'commission' => (float) $setting->commission_percentage,
            'tds' => (float) $setting->commission_tax_percentage,
        ], null];
    }
}
