<?php

namespace App\Services\Accounting;

use App\Models\Account\AccountSubType;
use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Ledger report: for each chart of accounts head in scope, the opening balance (lines before
 * $from), every line in the period with a running balance, totals and the closing balance;
 * heads grouped by sub type with sub type totals. Balances are debit minus credit (Dr positive).
 * Lines of deleted vouchers and lines replaced when a voucher was edited (soft-deleted) never count.
 * The same lines, summed, give the account tree: type → ledger groups, nested → head.
 */
class LedgerReport
{
    /** Amount columns of a tree node. */
    private const TREE_AMOUNTS = ['opening_debit', 'opening_credit', 'period_debit', 'period_credit', 'closing_debit', 'closing_credit'];

    /**
     * Opening / period / closing amounts per account type, ledger group (to any depth) and ledger,
     * with a grand total. A ledger's opening and closing are net, shown on one side; parents add
     * each side separately, over every ledger under them, listed or not.
     *
     * $zeroBalance picks the rows listed: 'activity' (an opening balance or lines in the period),
     * 'hide_closed' (a closing balance other than zero) or 'all' (every ledger and group).
     *
     * @param  array{account_type_id?: ?int, account_sub_type_id?: ?int, chart_of_account_id?: ?int, branch_id?: ?int, transaction_type_id?: ?int, fcy_only?: ?bool}  $scope
     */
    public function tree(array $scope, string $from, string $to, string $zeroBalance = 'activity'): array
    {
        $amounts = $this->lines($scope)
            ->where('te.transaction_date', '<=', $to)
            ->groupBy('coa.id')
            ->select('coa.id as head_id')
            ->selectRaw('SUM(CASE WHEN te.transaction_date < ? THEN COALESCE(t.debit_amount, 0) - COALESCE(t.credit_amount, 0) ELSE 0 END) as opening', [$from])
            ->selectRaw('SUM(CASE WHEN te.transaction_date >= ? THEN COALESCE(t.debit_amount, 0) ELSE 0 END) as debit', [$from])
            ->selectRaw('SUM(CASE WHEN te.transaction_date >= ? THEN COALESCE(t.credit_amount, 0) ELSE 0 END) as credit', [$from])
            ->get()->keyBy('head_id');

        $groups = DB::table('account_sub_types')
            ->get(['id', 'parent_id', 'account_type_id', 'code', 'name', 'sort_order', 'deleted_at'])->keyBy('id');
        $parents = $this->parents($groups, $scope['account_sub_type_id'] ?? null);

        // Ledgers with lines, plus every live one in scope when all are listed.
        $listAll = $zeroBalance === 'all';
        $heads = DB::table('chart_of_accounts as coa')
            ->join('account_sub_types as ast', 'ast.id', '=', 'coa.account_sub_type_id')
            ->join('account_types as at', 'at.id', '=', 'ast.account_type_id')
            ->where(function ($q) use ($amounts, $listAll) {
                $q->whereIn('coa.id', $amounts->keys()->all());
                if ($listAll) {
                    $q->orWhere(fn ($live) => $live->whereNull('coa.deleted_at')->whereNull('ast.deleted_at'));
                }
            });
        $this->accountScope($heads, $scope);
        $heads = $heads->get(['coa.id', 'coa.account_sub_type_id', 'coa.code', 'coa.account_name', 'coa.sort_order']);

        // Empty groups are listed too, unless the filters pick out particular ledgers.
        $emptyGroups = collect();
        if ($listAll && empty($scope['chart_of_account_id']) && empty($scope['fcy_only'])) {
            $emptyGroups = $groups->whereNull('deleted_at')
                ->when($scope['account_type_id'] ?? null, fn ($all, $id) => $all->where('account_type_id', (int) $id))
                ->when($scope['account_sub_type_id'] ?? null, fn ($all, $id) => $all->only(AccountSubType::descendantIds((int) $id)));
        }

        // Groups to place: those holding ledgers (or listed empty) and everything above them.
        $used = [];
        foreach ($heads->pluck('account_sub_type_id')->merge($emptyGroups->pluck('id')) as $id) {
            for (; $id && ! isset($used[$id]); $id = $parents[$id]) {
                $used[$id] = true;
            }
        }
        $childGroups = [];
        foreach (array_keys($used) as $id) {
            $childGroups[$parents[$id] ?? 0][] = $groups[$id];
        }
        $headsByGroup = $heads->groupBy('account_sub_type_id');

        $zero = array_fill_keys(self::TREE_AMOUNTS, 0.0);
        $add = function (array &$node, array $more): void {
            foreach (self::TREE_AMOUNTS as $key) {
                $node[$key] = round($node[$key] + $more[$key], 2);
            }
        };
        $ordered = function (array $items): array {
            usort($items, fn (array $a, array $b) => [$a['order'] === null, $a['order']] <=> [$b['order'] === null, $b['order']]
                ?: strnatcasecmp((string) $a['node']['code'], (string) $b['node']['code']));

            return array_column($items, 'node');
        };

        // Returns [amounts of everything under the group, its node or null when nothing is listed].
        $build = function (object $group) use (&$build, $childGroups, $headsByGroup, $amounts, $zeroBalance, $emptyGroups, $zero, $add, $ordered): array {
            $sum = $zero;
            $children = [];
            foreach ($childGroups[$group->id] ?? [] as $child) {
                [$childSum, $node] = $build($child);
                $add($sum, $childSum);
                if ($node) {
                    $children[] = ['order' => $child->sort_order, 'node' => $node];
                }
            }
            foreach ($headsByGroup[$group->id] ?? [] as $head) {
                $row = $amounts[$head->id] ?? null;
                $opening = round((float) ($row->opening ?? 0), 2);
                $debit = round((float) ($row->debit ?? 0), 2);
                $credit = round((float) ($row->credit ?? 0), 2);
                $closing = round($opening + $debit - $credit, 2);
                $own = [
                    'opening_debit' => max($opening, 0.0), 'opening_credit' => max(-$opening, 0.0),
                    'period_debit' => $debit, 'period_credit' => $credit,
                    'closing_debit' => max($closing, 0.0), 'closing_credit' => max(-$closing, 0.0),
                ];
                $add($sum, $own);
                $listed = match ($zeroBalance) {
                    'all' => true,
                    'hide_closed' => $closing != 0.0,
                    default => $opening != 0.0 || $debit != 0.0 || $credit != 0.0,
                };
                if ($listed) {
                    $children[] = ['order' => $head->sort_order, 'node' => ['kind' => 'ledger', 'chart_of_account_id' => (int) $head->id,
                        'code' => $head->code, 'account_name' => $head->account_name] + $own];
                }
            }
            $node = $children || $emptyGroups->has($group->id)
                ? ['kind' => 'group', 'id' => (int) $group->id, 'code' => $group->code, 'name' => $group->name] + $sum + ['children' => $ordered($children)]
                : null;

            return [$sum, $node];
        };

        $roots = collect($childGroups[0] ?? [])->groupBy('account_type_id');
        $allTypes = $listAll && ! array_filter(array_intersect_key($scope,
            array_flip(['account_type_id', 'account_sub_type_id', 'chart_of_account_id', 'fcy_only'])));
        $types = [];
        $total = $zero;
        foreach (DB::table('account_types')->orderBy('id')->get(['id', 'name']) as $type) {
            $sum = $zero;
            $children = [];
            foreach ($roots[$type->id] ?? [] as $group) {
                [$groupSum, $node] = $build($group);
                $add($sum, $groupSum);
                if ($node) {
                    $children[] = ['order' => $group->sort_order, 'node' => $node];
                }
            }
            $add($total, $sum);
            if ($children || $allTypes) {
                $types[] = ['id' => (int) $type->id, 'name' => $type->name] + $sum + ['children' => $ordered($children)];
            }
        }

        return ['types' => $types, 'total' => $total];
    }

    /**
     * Each group's parent as the tree uses it: none for a deleted parent, one of another account type,
     * one outside the chosen group, or where following parents would loop.
     *
     * @return array<int, ?int>
     */
    private function parents(Collection $groups, ?int $rootId): array
    {
        $inScope = $rootId ? array_flip(AccountSubType::descendantIds((int) $rootId)) : null;
        $parents = [];
        foreach ($groups as $group) {
            $parent = $groups[$group->parent_id] ?? null;
            $parents[$group->id] = $parent && ! $parent->deleted_at && $parent->account_type_id === $group->account_type_id && $group->id !== $rootId && ($inScope === null || isset($inScope[$parent->id]))
                ? (int) $parent->id : null;
        }
        foreach (array_keys($parents) as $id) {
            $seen = [];
            for ($at = $id; $parents[$at] !== null; $at = $parents[$at]) {
                $seen[$at] = true;
                if (isset($seen[$parents[$at]])) {
                    $parents[$at] = null;
                    break;
                }
            }
        }

        return $parents;
    }

    /**
     * @param  array{account_type_id?: ?int, account_sub_type_id?: ?int, chart_of_account_id?: ?int, branch_id?: ?int, transaction_type_id?: ?int}  $scope
     */
    public function build(array $scope, string $from, string $to): array
    {
        $openings = $this->lines($scope)
            ->where('te.transaction_date', '<', $from)
            ->groupBy('t.chart_of_account_id', ...self::LEDGER_COLUMNS)
            ->get(['t.chart_of_account_id', ...self::ledgerSelect(),
                DB::raw('SUM(COALESCE(t.debit_amount, 0)) - SUM(COALESCE(t.credit_amount, 0)) as opening')]);

        $rows = $this->lines($scope)
            ->whereBetween('te.transaction_date', [$from, $to])
            ->leftJoin('transaction_types as tt', 'tt.id', '=', 'te.transaction_type_id')
            ->leftJoin('clients as c', fn ($join) => $join->on('c.id', '=', 't.party_id')->where('t.party_type', Client::class))
            ->leftJoin('users as u', fn ($join) => $join->on('u.id', '=', 't.party_id')->where('t.party_type', User::class))
            ->orderBy('te.transaction_date')->orderBy('te.id')->orderBy('t.id')
            ->get(['t.id', 't.chart_of_account_id', ...self::ledgerSelect(),
                't.general_ledger', 't.description', 't.cheque_number', 't.debit_amount', 't.credit_amount',
                'te.id as entry_id', 'te.voucher_no', 'te.transaction_date', 'te.description as narration',
                'tt.name as voucher_type', 'tt.slug as voucher_slug', DB::raw('COALESCE(c.c_name, u.name) as party')]);

        $ledgers = [];
        foreach ($openings as $row) {
            $ledgers[$row->chart_of_account_id] = $this->ledger($row, round((float) $row->opening, 2));
        }
        foreach ($rows as $row) {
            $ledger = &$ledgers[$row->chart_of_account_id];
            $ledger ??= $this->ledger($row, 0.0);
            $debit = (float) $row->debit_amount;
            $credit = (float) $row->credit_amount;
            $ledger['closing_balance'] = round($ledger['closing_balance'] + $debit - $credit, 2);
            $ledger['total_debit'] = round($ledger['total_debit'] + $debit, 2);
            $ledger['total_credit'] = round($ledger['total_credit'] + $credit, 2);
            $ledger['lines'][] = [
                'id' => $row->id,
                'entry_id' => $row->entry_id,
                'date' => substr((string) $row->transaction_date, 0, 10),
                'voucher_no' => $row->voucher_no,
                'voucher_type' => $row->voucher_type,
                'voucher_slug' => $row->voucher_slug,
                'particulars' => $row->general_ledger,
                'description' => $row->description,
                'cheque_number' => $row->cheque_number,
                'narration' => $row->narration,
                'party' => $row->party,
                'debit' => $debit,
                'credit' => $credit,
                'balance' => $ledger['closing_balance'],
            ];
            unset($ledger);
        }

        // A head with no lines in the period and nothing brought forward has nothing to show.
        $ledgers = array_filter($ledgers, fn (array $ledger) => $ledger['lines'] || $ledger['opening_balance'] != 0.0);

        return $this->groupBySubType($ledgers);
    }

    /** Head and sub type columns carried on each ledger section. */
    private const LEDGER_COLUMNS = ['coa.code', 'coa.account_name', 'ast.id', 'ast.code', 'ast.name', 'at.name'];

    private static function ledgerSelect(): array
    {
        return ['coa.code as account_code', 'coa.account_name', 'ast.id as sub_type_id', 'ast.code as sub_type_code',
            'ast.name as sub_type_name', 'at.name as account_type'];
    }

    /** Live lines of live vouchers in scope. A voucher's branch is its policy's branch. */
    private function lines(array $scope): Builder
    {
        return DB::table('transactions as t')
            ->join('transaction_entries as te', 'te.id', '=', 't.transaction_entry_id')
            ->join('chart_of_accounts as coa', 'coa.id', '=', 't.chart_of_account_id')
            ->join('account_sub_types as ast', 'ast.id', '=', 'coa.account_sub_type_id')
            ->join('account_types as at', 'at.id', '=', 'ast.account_type_id')
            ->whereNull('t.deleted_at')
            ->whereNull('te.deleted_at')
            ->tap(fn (Builder $q) => $this->accountScope($q, $scope))
            ->when($scope['transaction_type_id'] ?? null, fn ($q, $id) => $q->where('te.transaction_type_id', $id))
            ->when($scope['branch_id'] ?? null, fn ($q, $id) => $q->whereExists(fn ($policy) => $policy->from('policies as p')
                ->whereColumn('p.id', 'te.policy_id')->where('p.branch_id', $id)));
    }

    /** Account filters on a query joining heads (coa), groups (ast) and types (at). A group includes those under it. */
    private function accountScope(Builder $query, array $scope): void
    {
        $query
            ->when($scope['chart_of_account_id'] ?? null, fn ($q, $id) => $q->where('coa.id', $id))
            ->when($scope['account_sub_type_id'] ?? null, fn ($q, $id) => $q->whereIn('ast.id', AccountSubType::descendantIds((int) $id)))
            ->when($scope['account_type_id'] ?? null, fn ($q, $id) => $q->where('at.id', $id))
            // Foreign currency ledgers are those behind a bank account in another currency.
            ->when($scope['fcy_only'] ?? null, fn ($q) => $q->whereExists(fn ($bank) => $bank->from('bank_accounts as ba')
                ->whereColumn('ba.chart_of_account_id', 'coa.id')->where('ba.currency', '!=', 'NPR')));
    }

    private function ledger(object $row, float $opening): array
    {
        return [
            'chart_of_account_id' => (int) $row->chart_of_account_id,
            'code' => $row->account_code,
            'account_name' => $row->account_name,
            'sub_type' => ['id' => (int) $row->sub_type_id, 'code' => $row->sub_type_code, 'name' => $row->sub_type_name, 'account_type' => $row->account_type],
            'opening_balance' => $opening,
            'total_debit' => 0.0,
            'total_credit' => 0.0,
            'closing_balance' => $opening,
            'lines' => [],
        ];
    }

    private function groupBySubType(array $ledgers): array
    {
        $subTypes = [];
        foreach ($ledgers as $ledger) {
            $meta = $ledger['sub_type'];
            unset($ledger['sub_type']);
            $subType = &$subTypes[$meta['id']];
            $subType ??= ['id' => $meta['id'], 'code' => $meta['code'], 'name' => $meta['name'], 'account_type' => $meta['account_type'],
                'opening_balance' => 0.0, 'total_debit' => 0.0, 'total_credit' => 0.0, 'closing_balance' => 0.0, 'ledgers' => []];
            foreach (['opening_balance', 'total_debit', 'total_credit', 'closing_balance'] as $key) {
                $subType[$key] = round($subType[$key] + $ledger[$key], 2);
            }
            $subType['ledgers'][] = $ledger;
            unset($subType);
        }

        $byCode = fn (array $a, array $b) => strnatcasecmp((string) $a['code'], (string) $b['code']);
        foreach ($subTypes as &$subType) {
            usort($subType['ledgers'], $byCode);
        }
        unset($subType);
        $subTypes = array_values($subTypes);
        usort($subTypes, $byCode);

        return $subTypes;
    }
}
