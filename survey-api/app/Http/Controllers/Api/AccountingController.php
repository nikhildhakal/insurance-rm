<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account\ChartOfAccount;
use App\Models\Account\Transaction;
use App\Models\Account\TransactionEntry;
use App\Models\FiscalYear;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Accounting dashboard. Every widget takes an optional fiscal_year_id: the period widgets
 * then cover that fiscal year (compared with the one before it), the trend shows its
 * months and the balance sheet is as of its end (or today, if it hasn't ended).
 */
class AccountingController extends Controller
{
    public function getKpis(Request $request)
    {
        [$start, $end, $prevStart, $prevEnd] = $this->resolveRange(
            $request->get('range', 'this_month'),
            $request
        );

        // ── 1. Vouchers ──────────────────────────────────────────────
        $voucherCount = TransactionEntry::whereBetween('transaction_date', [$start, $end])->count();
        $prevVoucherCount = TransactionEntry::whereBetween('transaction_date', [$prevStart, $prevEnd])->count();

        $voucherTrendPct = $prevVoucherCount > 0
            ? round((($voucherCount - $prevVoucherCount) / $prevVoucherCount) * 100, 1)
            : null;

        $vouchers = [
            'count' => $voucherCount,
            'previous_count' => $prevVoucherCount,
            'trend_pct' => $voucherTrendPct,
        ];

        // ── 2. Debit / Credit volume ─────────────────────────────────
        $totals = Transaction::query()
            ->whereHas('transactionEntry', fn ($q) => $q->whereBetween('transaction_date', [$start, $end]))
            ->selectRaw('SUM(debit_amount) as total_debit, SUM(credit_amount) as total_credit')
            ->first();

        $totalDebit = (float) ($totals->total_debit ?? 0);
        $totalCredit = (float) ($totals->total_credit ?? 0);

        $debitCredit = [
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'difference' => round($totalDebit - $totalCredit, 2),
            'is_balanced' => round($totalDebit - $totalCredit, 2) === 0.0,
        ];

        $totalAccounts = ChartOfAccount::count();
        $activeAccounts = Transaction::whereHas('transactionEntry', fn ($q) =>
            $q->whereBetween('transaction_date', [$start, $end])
        )
        ->distinct('chart_of_account_id')
        ->count('chart_of_account_id');
        
        return response()->json([
            'period' => ['from' => $start->toDateString(), 'to' => $end->toDateString()],
            'vouchers' => $vouchers,
            'debit_credit' => $debitCredit,
            'net_position' => $this->netPosition($end->copy()->min(Carbon::now())),
            'account_coverage' => ['active' => $activeAccounts, 'total' => $totalAccounts],
        ]);
    }

    public function getIncomeExpenseTrend(Request $request)
    {
        $months = max(1, (int) $request->input('months', 6));
        $now = Carbon::now();
        $bounds = null;
        if ($fiscalYear = $this->fiscalYear($request)) {
            // Only this fiscal year's vouchers, though its first and last months are partial.
            $bounds = [Carbon::parse($fiscalYear->start_date)->startOfDay(), Carbon::parse($fiscalYear->end_date)->endOfDay()];
            // The fiscal year's months, up to this month if it is still running.
            $start = Carbon::parse($fiscalYear->start_date)->startOfMonth();
            $last = Carbon::parse($fiscalYear->end_date)->min($now)->max($start);
            $months = (int) $start->diffInMonths($last->copy()->startOfMonth()) + 1;
            $now = $last;
        }
        // Count months from the 1st so subMonths never overflows (31 Jul - 1 month = 1 Jul).
        $now = $now->copy()->startOfMonth();
        $start = $now->copy()->subMonths($months - 1)->startOfMonth();

        $rows = Transaction::query()
            ->join(
                'transaction_entries',
                'transaction_entries.id',
                '=',
                'transactions.transaction_entry_id'
            )
            ->join(
                'chart_of_accounts',
                'chart_of_accounts.id',
                '=',
                'transactions.chart_of_account_id'
            )
            ->join(
                'account_sub_types',
                'account_sub_types.id',
                '=',
                'chart_of_accounts.account_sub_type_id'
            )
            ->join(
                'account_types',
                'account_types.id',
                '=',
                'account_sub_types.account_type_id'
            )
            ->where('account_types.status', 1)
            ->whereIn('account_types.slug', ['income', 'expenses'])
            ->whereNull('transaction_entries.deleted_at')
            ->whereBetween('transaction_entries.transaction_date', [
                $start,
                $now->copy()->endOfMonth(),
            ])
            ->when($bounds, fn ($q) => $q->whereBetween('transaction_entries.transaction_date', $bounds))
            ->selectRaw("
                DATE_FORMAT(transaction_entries.transaction_date, '%Y-%m') AS month,
                account_types.slug AS type,
                COALESCE(SUM(transactions.debit_amount), 0) AS total_debit,
                COALESCE(SUM(transactions.credit_amount), 0) AS total_credit
            ")
            ->groupByRaw("
                DATE_FORMAT(transaction_entries.transaction_date, '%Y-%m'),
                account_types.slug
            ")
            ->orderBy('month')
            ->get();

        $labels = collect(range(0, $months - 1))
            ->map(fn ($i) => $now->copy()
                ->subMonths($months - 1 - $i)
                ->format('Y-m'));

        return response()->json([
            'labels' => $labels->map(
                fn ($month) => Carbon::createFromFormat('!Y-m', $month)->format('M Y')
            )->values(),
            'income' => $labels->map(function ($month) use ($rows) {
                $row = $rows->first(
                    fn ($row) => $row->month === $month && $row->type === 'income'
                );

                return $row
                    ? round((float) $row->total_credit - (float) $row->total_debit, 2)
                    : 0;
            })->values(),
            'expense' => $labels->map(function ($month) use ($rows) {
                $row = $rows->first(
                    fn ($row) => $row->month === $month && $row->type === 'expenses'
                );

                return $row
                    ? round((float) $row->total_debit - (float) $row->total_credit, 2)
                    : 0;
            })->values(),
        ]);
    }

    public function recentVouchers(Request $request)
    {
        $fiscalYear = $this->fiscalYear($request);

        return TransactionEntry::query()
            ->when($fiscalYear, fn ($query) => $query->whereBetween('transaction_entries.transaction_date', [
                Carbon::parse($fiscalYear->start_date)->startOfDay(),
                Carbon::parse($fiscalYear->end_date)->endOfDay(),
            ]))
            ->select([
                'transaction_entries.id',
                'transaction_entries.voucher_no',
                'transaction_entries.transaction_date',
                'transaction_entries.vendor_id',
                'transaction_entries.policy_id',
                'transaction_entries.client_id',
                'transaction_entries.transaction_type_id',
            ])
            ->with([
                'vendor:id,vendor_id,name',
                'policy' => fn ($query) => $query->withTrashed()->select('id', 'client_id'),
                'policy.client' => fn ($query) => $query->withTrashed()->select('id', 'c_name'),
                'client' => fn ($query) => $query->select('id', 'c_name'),
                'transactionType:id,name,code',
            ])
            ->withSum('transactions as total_debit', 'debit_amount')
            ->withSum('transactions as total_credit', 'credit_amount')
            ->orderByDesc('transaction_entries.transaction_date')
            ->orderByDesc('transaction_entries.id')
            ->limit(10)
            ->get()
            ->map(fn ($entry) => [
                'id' => $entry->id,
                'voucher_no' => $entry->voucher_no,
                'date' => $entry->transaction_date,
                'type' => $entry->transactionType?->name,
                'type_code' => $entry->transactionType?->code,
                'vendor' => $entry->vendor?->name ?? $entry->client?->c_name ?? $entry->policy?->client?->c_name ?? '—',
                'amount' => (float) ($entry->total_debit ?? 0),
            ]);
    }

    public function balanceSheetSnapshot(Request $request)
    {
        $asOf = $request->input('as_of')
            ? Carbon::parse($request->input('as_of'))->endOfDay()
            : Carbon::now();
        if ($fiscalYear = $this->fiscalYear($request)) {
            $asOf = Carbon::parse($fiscalYear->end_date)->endOfDay()->min($asOf);
        }

        $rows = Transaction::query()
            ->join('transaction_entries', 'transaction_entries.id', '=', 'transactions.transaction_entry_id')
            ->join('chart_of_accounts', 'chart_of_accounts.id', '=', 'transactions.chart_of_account_id')
            ->join('account_sub_types', 'account_sub_types.id', '=', 'chart_of_accounts.account_sub_type_id')
            ->join('account_types', 'account_types.id', '=', 'account_sub_types.account_type_id')
            ->where('account_types.status', 1)
            ->whereIn('account_types.slug', ['assets', 'liabilities', 'equity', 'income', 'expenses'])
            ->whereNull('transaction_entries.deleted_at')
            ->where('transaction_entries.transaction_date', '<=', $asOf)
            ->selectRaw("
                account_types.slug as type_slug,
                account_sub_types.id as sub_type_id,
                account_sub_types.name as sub_type_name,
                SUM(transactions.debit_amount) as total_debit,
                SUM(transactions.credit_amount) as total_credit
            ")
            ->groupBy('account_types.slug', 'account_sub_types.id', 'account_sub_types.name')
            ->get();

        // Normal balance: assets = debit-normal (Dr - Cr); liabilities & equity = credit-normal (Cr - Dr)
        $normalize = fn ($row) => round(
            (float) ($row->type_slug === 'assets'
                ? $row->total_debit - $row->total_credit
                : $row->total_credit - $row->total_debit),
            2
        );

        $breakdown = ['assets' => [], 'liabilities' => [], 'equity' => []];
        $totals = ['assets' => 0.0, 'liabilities' => 0.0, 'equity' => 0.0];

        // Income less expenses not yet closed to equity (premium income, commission, ...):
        // shown under equity so the snapshot balances.
        $earnings = round($rows->whereIn('type_slug', ['income', 'expenses'])
            ->sum(fn ($row) => (float) $row->total_credit - (float) $row->total_debit), 2);
        $rows = $rows->whereIn('type_slug', ['assets', 'liabilities', 'equity']);

        foreach ($rows as $row) {
            $balance = $normalize($row);
            if ($balance == 0) continue; // skip unused sub-types

            $breakdown[$row->type_slug][] = [
                'sub_type_id' => $row->sub_type_id,
                'label' => $row->sub_type_name,
                'value' => $balance,
            ];

            $totals[$row->type_slug] += $balance;
        }

        if ($earnings != 0) {
            $breakdown['equity'][] = ['sub_type_id' => null, 'label' => 'Current Earnings (income less expenses)', 'value' => $earnings];
            $totals['equity'] += $earnings;
        }

        $assets = round($totals['assets'], 2);
        $liabilities = round($totals['liabilities'], 2);
        $equity = round($totals['equity'], 2);

        return response()->json([
            'as_of' => $asOf->toDateString(),
            'labels' => ['Assets', 'Liabilities', 'Equity'],
            'totals' => [
                'assets' => $assets,
                'liabilities' => $liabilities,
                'equity' => $equity,
                // Should be ~0 in a fully balanced ledger: Assets - (Liabilities + Equity)
                'balance_check' => round($assets - ($liabilities + $equity), 2),
            ],
            'breakdown' => $breakdown,
        ]);
    }

    public function chartOfAccountsBreakdown(Request $request)
    {
        $typeSlug = $request->input('type', 'expenses');

        abort_unless(
            in_array($typeSlug, ['expenses', 'income'], true),
            422,
            'The type must be expenses or income.'
        );

        [$start, $end] = $this->resolveRange(
            $request->input('range', 'this_month'),
            $request
        );

        $rows = Transaction::query()
            ->join(
                'chart_of_accounts',
                'chart_of_accounts.id',
                '=',
                'transactions.chart_of_account_id'
            )
            ->join(
                'account_sub_types',
                'account_sub_types.id',
                '=',
                'chart_of_accounts.account_sub_type_id'
            )
            ->join(
                'account_types',
                'account_types.id',
                '=',
                'account_sub_types.account_type_id'
            )
            ->join(
                'transaction_entries',
                'transaction_entries.id',
                '=',
                'transactions.transaction_entry_id'
            )
            ->where('account_types.status', 1)
            ->where('account_types.slug', $typeSlug)
            ->whereNull('transaction_entries.deleted_at')
            ->whereBetween('transaction_entries.transaction_date', [$start, $end])
            ->selectRaw('
                account_sub_types.id AS sub_type_id,
                account_sub_types.name AS sub_type_name,
                COALESCE(SUM(transactions.debit_amount), 0) AS total_debit,
                COALESCE(SUM(transactions.credit_amount), 0) AS total_credit
            ')
            ->groupBy(
                'account_sub_types.id',
                'account_sub_types.name'
            )
            ->get();

        $items = $rows
            ->map(function ($row) use ($typeSlug) {
                $value = $typeSlug === 'expenses'
                    ? (float) $row->total_debit - (float) $row->total_credit
                    : (float) $row->total_credit - (float) $row->total_debit;

                return [
                    'label' => $row->sub_type_name,
                    'value' => round($value, 2),
                ];
            })
            ->filter(fn ($item) => $item['value'] > 0)
            ->sortByDesc('value')
            ->values();

        $top = $items->take(7);
        $rest = $items->slice(7);

        if ($rest->isNotEmpty()) {
            $top->push([
                'label' => 'Other',
                'value' => round($rest->sum('value'), 2),
            ]);
        }

        return response()->json([
            'type' => $typeSlug,
            'total' => round($items->sum('value'), 2),
            'items' => $top->values(),
        ]);
    }

    /** Assets and liabilities as of a date (default: today). */
    protected function netPosition(?Carbon $asOf = null)
    {
        $balances = Transaction::query()
            ->join('transaction_entries', 'transaction_entries.id', '=', 'transactions.transaction_entry_id')
            ->whereNull('transaction_entries.deleted_at')
            ->when($asOf, fn ($q) => $q->where('transaction_entries.transaction_date', '<=', $asOf))
            ->where('account_types.status', 1)
            ->whereIn('account_types.slug', ['assets', 'liabilities'])
            ->selectRaw('
                account_types.slug,
                SUM(transactions.debit_amount) as total_debit,
                SUM(transactions.credit_amount) as total_credit
            ')
            ->join('chart_of_accounts', 'transactions.chart_of_account_id', '=', 'chart_of_accounts.id')
            ->join('account_sub_types', 'chart_of_accounts.account_sub_type_id', '=', 'account_sub_types.id')
            ->join('account_types', 'account_sub_types.account_type_id', '=', 'account_types.id')
            ->groupBy('account_types.slug')
            ->get()
            ->keyBy('slug');

        $assets = (float) ($balances['assets']->total_debit ?? 0)
            - (float) ($balances['assets']->total_credit ?? 0);

        $liabilities = (float) ($balances['liabilities']->total_credit ?? 0)
            - (float) ($balances['liabilities']->total_debit ?? 0);

        return [
            'assets' => $assets,
            'liabilities' => $liabilities,
            'net_position' => $assets - $liabilities,
        ];
    }

    private function resolveRange(string $range, Request $request): array
    {
        if ($fiscalYear = $this->fiscalYear($request)) {
            $start = Carbon::parse($fiscalYear->start_date)->startOfDay();
            $end = Carbon::parse($fiscalYear->end_date)->endOfDay();
            $previous = FiscalYear::query()
                ->whereDate('start_date', '<', $start)
                ->orderByDesc('start_date')
                ->first(['start_date', 'end_date']);
            $prevStart = $previous ? Carbon::parse($previous->start_date)->startOfDay() : $start->copy()->subYear();
            $prevEnd = $previous ? Carbon::parse($previous->end_date)->endOfDay() : $start->copy()->subDay()->endOfDay();

            return [$start, $end, $prevStart, $prevEnd];
        }

        $now = Carbon::now();

        switch ($range) {
            case 'today':
                $start = $now->copy()->startOfDay();
                $end = $now->copy()->endOfDay();
                $prevStart = $start->copy()->subDay();
                $prevEnd = $end->copy()->subDay();
                break;

            case 'this_week':
                $start = $now->copy()->startOfWeek();
                $end = $now->copy()->endOfWeek();
                $prevStart = $start->copy()->subWeek();
                $prevEnd = $end->copy()->subWeek();
                break;

            case 'this_quarter':
                $start = $now->copy()->firstOfQuarter();
                $end = $now->copy()->lastOfQuarter();
                $prevStart = $start->copy()->subQuarter();
                $prevEnd = $prevStart->copy()->lastOfQuarter();
                break;

            case 'this_year':
                $start = $now->copy()->startOfYear();
                $end = $now->copy()->endOfYear();
                $prevStart = $start->copy()->subYear();
                $prevEnd = $end->copy()->subYear();
                break;

            case 'custom':
                $from = $request->input('from');
                $to = $request->input('to');

                abort_if(!$from || !$to, 422, 'Both "from" and "to" are required for a custom range.');

                $start = Carbon::parse($from)->startOfDay();
                $end = Carbon::parse($to)->endOfDay();

                // Previous period = same length immediately before the custom range
                $days = $start->diffInDays($end) + 1;
                $prevEnd = $start->copy()->subDay()->endOfDay();
                $prevStart = $prevEnd->copy()->subDays($days - 1)->startOfDay();
                break;

            case 'this_month':
            default:
                $start = $now->copy()->startOfMonth();
                $end = $now->copy()->endOfMonth();
                $prevStart = $start->copy()->subMonth();
                $prevEnd = $prevStart->copy()->endOfMonth();
                break;
        }

        return [$start, $end, $prevStart, $prevEnd];
    }

    private function fiscalYear(Request $request): ?FiscalYear
    {
        $request->validate(['fiscal_year_id' => ['nullable', 'integer', 'exists:fiscal_years,id']]);
        $id = $request->input('fiscal_year_id');

        return $id ? FiscalYear::query()->find($id, ['id', 'fiscal_year', 'start_date', 'end_date']) : null;
    }
}
