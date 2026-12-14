<?php

namespace App\Services\Accounting;

use App\Models\Account\AccountHeadMapping;
use App\Models\Client;
use App\Models\Department;
use App\Models\Policy;
use App\Models\User;

/**
 * Turns a policy's premium components into balanced voucher lines using the voucher
 * head mapping:
 *
 *  - a class's own mapping row wins over the all-classes row
 *  - zero amounts are skipped; a negative amount posts on the opposite side
 *  - `reverse` swaps every side (refund / cancellation endorsements)
 *  - party lines are tagged with the policy's client or agent user
 *
 * Returns no lines when every amount is zero (e.g. nil endorsements). Fails, listing
 * every reason, when a non-zero amount has no ledger head, a party line has no
 * party, or debits and credits differ.
 */
class PremiumVoucherBuilder
{
    public function __construct(private readonly PremiumComponentExtractor $extractor) {}

    /** @return list<VoucherLine> */
    public function forPolicy(Policy $policy, bool $reverse = false): array
    {
        return $this->linesFor($policy, $this->extractor->forPolicy($policy), $reverse);
    }

    /**
     * Refund / cancellation: the premium mapping with every side reversed (party Cr, income
     * Dr, commission Cr, agent Dr). Works whether the summary stores the refund as
     * positive amounts or negative ones.
     *
     * @return list<VoucherLine>
     */
    public function refundForPolicy(Policy $policy): array
    {
        $components = $this->extractor->forPolicy($policy);

        return $this->linesFor($policy, $components, reverse: $components->amount('party_receivable') > 0);
    }

    /** @return list<VoucherLine> */
    private function linesFor(Policy $policy, PremiumComponents $components, bool $reverse): array
    {
        $mappings = AccountHeadMapping::forVoucher(AccountHeadMapping::VOUCHER_PREMIUM, $policy->department_id)->get();
        $className = Department::query()->whereKey($policy->department_id)->value('name');

        return self::lines($components, $mappings, $policy->department_id, $policy->client_id, $policy->agent_id, $reverse, $className);
    }

    /**
     * Pure: no database.
     *
     * @param  iterable<AccountHeadMapping>  $mappings  active premium rows for the class and all classes
     * @return list<VoucherLine>
     */
    public static function lines(
        PremiumComponents $components,
        iterable $mappings,
        ?int $departmentId,
        ?int $clientId,
        ?int $agentId,
        bool $reverse = false,
        ?string $className = null,
    ): array {
        $heads = self::resolveHeads($mappings, AccountHeadMapping::VOUCHER_PREMIUM, $departmentId);
        $definitions = AccountHeadMapping::COMPONENTS[AccountHeadMapping::VOUCHER_PREMIUM];
        $parties = [
            AccountHeadMapping::PARTY_CLIENT => $clientId ? [Client::class, $clientId] : null,
            AccountHeadMapping::PARTY_AGENT => $agentId ? [User::class, $agentId] : null,
        ];

        $lines = [];
        $problems = [];
        foreach ($definitions as $component => $definition) {
            $amount = round($components->amount($component), 2);
            if ($amount == 0.0) {
                continue;
            }

            $head = $heads[$component] ?? null;
            if (!$head) {
                $problems[] = "No ledger head for {$definition['label']}"
                    .($className ? " in {$className}" : '')
                    .' (Accounting → Voucher Head Mapping).';
                continue;
            }

            $party = $definition['party_role'] ? ($parties[$definition['party_role']] ?? null) : null;
            if ($definition['party_role'] && !$party) {
                $who = $definition['party_role'] === AccountHeadMapping::PARTY_CLIENT ? 'customer' : $definition['party_role'];
                $problems[] = "{$definition['label']} needs a {$who}, but the policy has none.";
                continue;
            }

            // Each flag flips the side once. (Parenthesised: `=` binds tighter than `xor`.)
            $debitSide = (($definition['side'] === AccountHeadMapping::SIDE_DEBIT) xor $reverse xor ($amount < 0));
            $value = abs($amount);
            $lines[] = new VoucherLine(
                component: $component,
                chartOfAccountId: (int) $head->chart_of_account_id,
                debit: $debitSide ? $value : 0.0,
                credit: $debitSide ? 0.0 : $value,
                narration: $definition['label'],
                partyType: $party[0] ?? null,
                partyId: $party[1] ?? null,
            );
        }

        if (!$problems) {
            $debit = round(array_sum(array_map(fn (VoucherLine $l) => $l->debit, $lines)), 2);
            $credit = round(array_sum(array_map(fn (VoucherLine $l) => $l->credit, $lines)), 2);
            if ($debit !== $credit) {
                $problems[] = sprintf('The voucher does not balance: debit %.2f, credit %.2f.', $debit, $credit);
            }
        }

        if ($problems) {
            throw new PolicyVoucherException($problems);
        }

        return $lines;
    }

    /** @return array<string, AccountHeadMapping> component => row, class row over all-classes row */
    public static function resolveHeads(iterable $mappings, string $voucherType, ?int $departmentId): array
    {
        $heads = [];
        foreach ($mappings as $row) {
            if (!$row->is_active || $row->voucher_type !== $voucherType) {
                continue;
            }
            $forClass = $row->department_id !== null;
            if ($forClass && (int) $row->department_id !== (int) $departmentId) {
                continue;
            }
            if ($forClass || !isset($heads[$row->component])) {
                $heads[$row->component] = $row;
            }
        }

        return $heads;
    }
}
