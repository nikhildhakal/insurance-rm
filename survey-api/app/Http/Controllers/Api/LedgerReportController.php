<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\FiscalYear;
use App\Services\Accounting\LedgerReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Ledger report: account tree and per-head lines, for a fiscal year or date range. */
class LedgerReportController extends Controller
{
    public function show(Request $request, LedgerReport $report): JsonResponse
    {
        [$scope, $period] = $this->filters($request);
        if (! array_intersect_key(array_filter($scope), array_flip(['account_type_id', 'account_sub_type_id', 'chart_of_account_id']))) {
            // Without an account scope this would list every line in the books.
            throw ValidationException::withMessages(['scope' => 'Pick an account type, ledger group or ledger.']);
        }

        return response()->json($period + ['sub_types' => $report->build($scope, $period['from'], $period['to'])]);
    }

    /** Account tree totals; sums only, so no account scope is needed. */
    public function tree(Request $request, LedgerReport $report): JsonResponse
    {
        [$scope, $period] = $this->filters($request);
        $zeroBalance = $request->validate(['zero_balance' => ['nullable', Rule::in(['activity', 'hide_closed', 'all'])]])['zero_balance'] ?? null;

        return response()->json($period + $report->tree($scope, $period['from'], $period['to'], $zeroBalance ?? 'activity'));
    }

    /** Branch filter options. Disabled and deleted branches stay listed: their vouchers are still in the books. */
    public function branches(Request $request): JsonResponse
    {
        $pinned = $request->user()->pinnedBranchId();

        return response()->json([
            'branches' => Branch::withTrashed()->when($pinned, fn ($q) => $q->whereKey($pinned))
                ->orderBy('branch_name_english')->get(['id', 'branch_name_english', 'branch_code', 'deleted_at']),
            'pinned_branch_id' => $pinned,
        ]);
    }

    /**
     * @return array{0: array<string, mixed>, 1: array{from: string, to: string, fiscal_year: ?array}}
     */
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'account_type_id' => ['nullable', 'integer', Rule::exists('account_types', 'id')],
            'account_sub_type_id' => ['nullable', 'integer', Rule::exists('account_sub_types', 'id')],
            'chart_of_account_id' => ['nullable', 'integer', Rule::exists('chart_of_accounts', 'id')],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')],
            'transaction_type_id' => ['nullable', 'integer', Rule::exists('transaction_types', 'id')],
            'fcy_only' => ['nullable', 'boolean'],
            'fiscal_year_id' => ['nullable', 'integer', Rule::exists('fiscal_years', 'id')],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);
        $scope = array_intersect_key($data, array_flip(
            ['account_type_id', 'account_sub_type_id', 'chart_of_account_id', 'branch_id', 'transaction_type_id', 'fcy_only']));
        // Branch users only ever see their own branch.
        if ($pinned = $request->user()->pinnedBranchId()) {
            $scope['branch_id'] = $pinned;
        }

        // Period: the given dates, else the chosen fiscal year, else the year covering today.
        $fiscalYear = FiscalYear::query()->find($data['fiscal_year_id'] ?? FiscalYear::idForDate(now()->toDateString()),
            ['id', 'fiscal_year', 'start_date', 'end_date']);
        $from = $data['date_from'] ?? $fiscalYear?->start_date?->toDateString() ?? now()->startOfYear()->toDateString();
        $to = $data['date_to'] ?? $fiscalYear?->end_date?->toDateString() ?? now()->toDateString();

        // The request rule only compares dates that were sent; a defaulted one can still reverse them.
        if ($from > $to) {
            throw ValidationException::withMessages(['date_to' => "Date to ({$to}) is before date from ({$from})."]);
        }

        return [$scope, ['from' => $from, 'to' => $to, 'fiscal_year' => $fiscalYear?->only(['id', 'fiscal_year'])]];
    }
}
