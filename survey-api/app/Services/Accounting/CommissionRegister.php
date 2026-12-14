<?php

namespace App\Services\Accounting;

use App\Models\Account\AccountHeadMapping;
use App\Models\Account\TransactionType;
use App\Models\CommissionPayment;
use App\Models\FiscalYear;
use App\Models\Policy;
use App\Models\User;
use App\Services\DocumentNumberService;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Agency commission per policy. What is payable is read from the posted premium voucher so it
 * always agrees with the ledger; what was paid is read from the commission vouchers. Payable: premium collected and not yet on a commission voucher. A refund or
 * cancellation voucher carries negative commission and is payable (deductible) straight away.
 */
class CommissionRegister
{
    private const ORDER_BY = ['vat_bill_no', 'vat_date', 'receipt_no', 'receipt_date', 'document_no', 'insured_name'];

    public function __construct(private readonly DocumentNumberService $numbers) {}

    private const DETAIL_COLUMNS = [
        'u.name as agent_name', 'u.code as user_code', 'up.code as profile_code', 'c.c_name as client_name',
        'p.id as policy_id', 'p.branch_id', 'p.fiscal_year_id', 'p.department_id', 'p.product_id', 'p.policy_number', 'p.document_no', 'p.endorsement_no',
        'p.policy_type', 'p.endorsement_type', 'p.policy_data', 'p.policy_summary', 'p.issue_date_ad', 'p.approved_at',
        'd.name as department_name', 'pr.product_name as class_name',
        'p.credit_note_generated_at',
        'ti.invoice_no', 'ti.created_at as invoiced_at', 'ti.branch_id as invoice_branch_id', 'ti.fiscal_year_id as invoice_fiscal_year_id',
        'pc.receipt_no', 'pc.collection_date', 'pc.payment_mode',
    ];

    /** @return list<array<string, mixed>> */
    public function payable(array $filters = []): array
    {
        $query = $this->agentLines()->join('policies as p', 'p.id', '=', 'te.policy_id');
        $entries = $this->withPolicyDetails($query, 't.party_id')
            ->whereNull('p.deleted_at')
            ->whereNotIn('p.id', DB::table('commission_payment_items')->select('policy_id'))
            // Net commission: positive is owed to the agent, negative is a refund to deduct.
            ->where(fn ($q) => $q->whereNotNull('pc.id')->orWhereColumn('t.debit_amount', '>', 't.credit_amount'))
            ->when($filters['agent_id'] ?? null, fn ($q, $id) => $q->where('t.party_id', $id))
            ->get([
                'te.id as entry_id', 't.party_id as agent_id', 't.debit_amount', 't.credit_amount',
                ...self::DETAIL_COLUMNS,
            ]);

        return $this->filterAndSort($this->ledgerRows($entries), $filters, keepRefunds: true);
    }

    /**
     * Paid commission, one row per policy. Amounts are the ones saved on the commission voucher,
     * so later ledger changes don't rewrite what was paid.
     *
     * @return list<array<string, mixed>>
     */
    public function paid(array $filters = []): array
    {
        $query = DB::table('commission_payment_items as i')
            ->join('commission_payments as cp', 'cp.id', '=', 'i.commission_payment_id')
            // Deleted policies stay on the statement: their commission was paid.
            ->join('policies as p', 'p.id', '=', 'i.policy_id');
        $items = $this->withPolicyDetails($query, 'cp.agent_id')
            ->when($filters['agent_id'] ?? null, fn ($q, $id) => $q->where('cp.agent_id', $id))
            ->when($filters['voucher_no'] ?? null, fn ($q, $number) => $q->where('cp.voucher_no', $number))
            ->get([
                'cp.agent_id', 'cp.voucher_no', 'cp.payment_date',
                'i.actual_premium', 'i.premium', 'i.commission', 'i.tds', 'i.net',
                ...self::DETAIL_COLUMNS,
            ]);

        $rows = $this->describe($items)->map(function (array $row, int $index) use ($items) {
            $item = $items[$index];
            foreach (['actual_premium', 'premium', 'commission', 'tds', 'net'] as $key) {
                $row[$key] = round((float) $item->{$key}, 2);
            }

            return $row + ['voucher_no' => $item->voucher_no, 'payment_date' => $this->date($item->payment_date)];
        });

        // A picked voucher is always shown whole, so its totals can be reconciled.
        if (!empty($filters['voucher_no'])) {
            unset($filters['fiscal_year_id'], $filters['date_from'], $filters['date_to']);
        }

        return $this->filterAndSort($rows, $filters, keepRefunds: false);
    }

    /**
     * Statement rows rolled up to one per commission voucher.
     *
     * @param  list<array<string, mixed>>  $rows  from paid()
     * @return list<array<string, mixed>>
     */
    public function summarize(array $rows): array
    {
        return collect($rows)->groupBy('voucher_no')->map(fn (Collection $own) => [
            ...array_intersect_key($own->first(), array_flip(['voucher_no', 'payment_date', 'agent_code', 'agent_name'])),
            'policy_count' => $own->count(),
            ...$this->totals($own->all()),
        ])->sortKeys()->values()->all();
    }

    /** @return array{premium: float, commission: float, tds: float, net: float} */
    public function totals(array $rows): array
    {
        $sum = fn (string $key) => round(array_sum(array_column($rows, $key)), 2);

        return ['premium' => $sum('premium'), 'commission' => $sum('commission'), 'tds' => $sum('tds'), 'net' => $sum('net')];
    }

    /** Invoice, receipt, agent and customer of each policy `p`. */
    private function withPolicyDetails(Builder $query, string $agentColumn): Builder
    {
        return $query
            ->leftJoin('tax_invoices as ti', 'ti.policy_id', '=', 'p.id')
            ->leftJoin('premium_collections as pc', 'pc.tax_invoice_id', '=', 'ti.id')
            ->leftJoin('users as u', 'u.id', '=', $agentColumn)
            ->leftJoin('user_profiles as up', 'up.user_id', '=', 'u.id')
            ->leftJoin('clients as c', 'c.id', '=', 'p.client_id')
            ->leftJoin('departments as d', 'd.id', '=', 'p.department_id')
            ->leftJoin('products as pr', 'pr.id', '=', 'p.product_id');
    }

    /**
     * Records one commission voucher for one agent's policies, in full. Posts nothing to the
     * ledger. Amounts are recomputed here, never taken from the request.
     *
     * @param  list<int>  $policyIds
     */
    public function pay(array $policyIds, string $paymentDate, int $userId, ?int $pinnedBranchId): CommissionPayment
    {
        $policyIds = array_values(array_unique(array_map('intval', $policyIds)));

        $fiscalYearId = FiscalYear::idForDate($paymentDate) ?? throw ValidationException::withMessages([
            'payment_date' => "No fiscal year covers {$paymentDate}. Add it under Fiscal Years first.",
        ]);

        return DB::transaction(function () use ($policyIds, $paymentDate, $userId, $pinnedBranchId, $fiscalYearId) {
            // A second save of the same policies waits here, then no longer finds them payable.
            DB::table('policies')->whereIn('id', $policyIds)->orderBy('id')->lockForUpdate()->get(['id']);

            $payable = collect($this->payable(['branch_id' => $pinnedBranchId]));
            $selected = $payable->whereIn('policy_id', $policyIds);
            if (!$policyIds || $selected->count() !== count($policyIds)) {
                $this->refuse('Some selected policies are no longer payable. Reload the list.');
            }
            if ($selected->pluck('agent_id')->unique()->count() > 1) {
                $this->refuse('Select policies of one agent only.');
            }
            $agentId = $selected->first()['agent_id'];
            $left = $payable->where('agent_id', $agentId)->where('is_refund', true)->whereNotIn('policy_id', $policyIds);
            if ($left->isNotEmpty()) {
                $this->refuse("Include the agent's outstanding refunds: ".$left->pluck('document_no')->implode(', ').'.');
            }
            $total = fn (string $key) => round($selected->sum($key), 2);
            if ($total('net') <= 0) {
                $this->refuse('The net payable must be above zero.');
            }

            $branches = $selected->pluck('branch_id')->unique();
            $branchId = $branches->count() === 1 && $branches->first() ? (int) $branches->first() : null;

            $payment = CommissionPayment::create([
                'voucher_no' => $this->numbers->next('commission_voucher', 'CMV', $branchId, $fiscalYearId),
                'agent_id' => $agentId,
                'branch_id' => $branchId,
                'fiscal_year_id' => $fiscalYearId,
                'payment_date' => $paymentDate,
                'total_commission' => $total('commission'),
                'total_tds' => $total('tds'),
                'total_net' => $total('net'),
                'created_by' => $userId,
            ]);
            foreach ($selected as $row) {
                $payment->items()->create(array_intersect_key($row,
                    array_flip(['policy_id', 'actual_premium', 'premium', 'commission', 'tds', 'net'])));
            }

            return $payment;
        });
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['policy_ids' => $message]);
    }

    /** Agent party lines of live premium vouchers. */
    public function agentLines(): Builder
    {
        return DB::table('transaction_entries as te')
            ->join('transactions as t', 't.transaction_entry_id', '=', 'te.id')
            ->where('te.transaction_type_id', TransactionType::idForSlug(TransactionType::PREMIUM_VOUCHER))
            ->whereNull('te.deleted_at')
            ->whereNull('t.deleted_at')
            ->where('t.party_type', User::class);
    }

    /** Payable rows: policy description plus the amounts posted on the premium voucher. */
    private function ledgerRows(Collection $entries): Collection
    {
        $labels = AccountHeadMapping::COMPONENTS[AccountHeadMapping::VOUCHER_PREMIUM];
        $commissionLabel = $labels['agency_commission']['label'];
        $tdsLabel = $labels['tds_on_commission']['label'];

        $lines = DB::table('transactions')
            ->whereIn('transaction_entry_id', $entries->pluck('entry_id'))
            ->whereIn('general_ledger', [$commissionLabel, $tdsLabel])
            ->whereNull('deleted_at')
            ->get(['transaction_entry_id', 'general_ledger', 'debit_amount', 'credit_amount'])
            ->groupBy('transaction_entry_id');

        foreach ($entries as $e) {
            $e->net = round((float) $e->credit_amount - (float) $e->debit_amount, 2);
        }

        return $this->describe($entries)->map(function (array $row, int $index) use ($entries, $lines, $commissionLabel, $tdsLabel) {
            $e = $entries[$index];
            $own = $lines->get($e->entry_id, collect());
            $sum = fn (string $label, string $plus, string $minus) => round(
                $own->where('general_ledger', $label)->sum(fn ($l) => (float) $l->{$plus} - (float) $l->{$minus}), 2);
            [$actual, $premium] = $this->premiums($e, $row['is_refund'] ? -1 : 1);

            return $row + [
                'actual_premium' => $actual,
                'premium' => $premium,
                'commission' => $sum($commissionLabel, 'debit_amount', 'credit_amount'),
                'tds' => $sum($tdsLabel, 'credit_amount', 'debit_amount'),
                'net' => $e->net,
            ];
        });
    }

    /**
     * Everything on a row except the amounts. Keys follow $records; a negative `net` is a refund.
     */
    private function describe(Collection $records): Collection
    {
        $creditNotes = DB::table('policy_documents')
            ->where('document_type', 'credit_note')
            ->whereIn('policy_id', $records->pluck('policy_id'))
            ->pluck('document_no', 'policy_id');
        $data = $records->mapWithKeys(fn ($e) => [$e->policy_id => json_decode($e->policy_data ?: '{}', true) ?: []]);
        $banks = DB::table('clients')
            ->whereIn('id', $data->pluck('bank_finance_client_id')->filter(fn ($id) => is_numeric($id)))
            ->pluck('c_name', 'id');

        return $records->map(function ($e) use ($creditNotes, $data, $banks) {
            $refund = (float) $e->net < 0;
            $form = $data[$e->policy_id];

            return [
                'policy_id' => (int) $e->policy_id,
                'agent_id' => (int) $e->agent_id,
                'agent_code' => $e->profile_code ?: $e->user_code,
                'agent_name' => $e->agent_name,
                'branch_id' => $e->invoice_branch_id ?? $e->branch_id,
                'fiscal_year_id' => $e->invoice_fiscal_year_id ?? $e->fiscal_year_id,
                'department_id' => $e->department_id,
                'department_name' => $e->department_name,
                'class_id' => $e->product_id,
                'field_officer_id' => is_numeric($form['development_officer'] ?? null) ? (int) $form['development_officer'] : null,
                'issued_date' => $this->date($e->issue_date_ad ?? $e->approved_at),
                'insured_name' => $e->client_name ?: ($form['insured_name'] ?? null),
                'bank_finance' => ($form['bank_finance'] ?? null)
                    ?: (is_numeric($form['bank_finance_client_id'] ?? null) ? ($banks[$form['bank_finance_client_id']] ?? null) : null),
                'class_name' => $e->class_name,
                'policy_number' => $e->policy_number,
                'document_no' => $e->endorsement_no ?: $e->document_no,
                'vat_bill_no' => $refund ? ($creditNotes[$e->policy_id] ?? null) : $e->invoice_no,
                'vat_date' => $this->date($refund ? $e->credit_note_generated_at : $e->invoiced_at),
                'receipt_no' => $e->receipt_no,
                'receipt_date' => $this->date($e->collection_date),
                'payment_type' => $e->payment_mode,
                'is_refund' => $refund,
            ];
        });
    }

    /** @return array{0: float, 1: float} [premium before VAT, premium commission is calculated on] */
    private function premiums(object $entry, int $sign): array
    {
        $summary = json_decode($entry->policy_summary ?: '{}', true) ?: [];
        $actual = abs((float) ($summary['premium_total']['amount'] ?? 0));
        $stampExempt = (new Policy)->forceFill([
            'policy_type' => $entry->policy_type,
            'endorsement_type' => $entry->endorsement_type,
        ])->isStampExempt();

        try {
            $base = abs(PremiumComponentExtractor::calculate($summary, [], null, $stampExempt)->commissionBase);
        } catch (PolicyVoucherException) {
            $base = $actual; // older summaries that no longer add up
        }

        return [round($sign * $actual, 2), round($sign * $base, 2)];
    }

    private function filterAndSort(Collection $rows, array $filters, bool $keepRefunds): array
    {
        $basis = ($filters['date_basis'] ?? null) === 'receipt_date' ? 'receipt_date' : 'vat_date';
        foreach (['branch_id', 'field_officer_id'] as $key) {
            if (!empty($filters[$key])) {
                $rows = $rows->where($key, (int) $filters[$key]);
            }
        }
        // Payable refunds stay listed whatever period is picked, so they can't be left out of a payment.
        $rows = $rows->filter(fn (array $row) => ($keepRefunds && $row['is_refund']) || (
            (empty($filters['fiscal_year_id']) || (int) $row['fiscal_year_id'] === (int) $filters['fiscal_year_id'])
            && (empty($filters['date_from']) || $row[$basis] >= $filters['date_from'])
            && (empty($filters['date_to']) || ($row[$basis] !== null && $row[$basis] <= $filters['date_to']))
        ));
        $order = in_array($filters['order_by'] ?? null, self::ORDER_BY, true) ? $filters['order_by'] : 'vat_date';

        return $rows->sortBy([
            fn (array $a, array $b) => strnatcasecmp((string) $a[$order], (string) $b[$order]),
            fn (array $a, array $b) => $a['policy_id'] <=> $b['policy_id'],
        ])->values()->all();
    }

    private function date(?string $value): ?string
    {
        return $value ? substr($value, 0, 10) : null;
    }
}
