<?php

namespace App\Services\Reports;

use App\Models\Policy;
use App\Services\Accounting\PremiumComponentExtractor;
use App\Support\NepaliDate;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * IRD VAT sales register: tax invoices and credit notes with the fields IRD Nepal asks for.
 * Credit note amounts are negative so totals net sales against returns.
 *
 * Filters: fiscal_year_id (required), branch_id, vat_bill (both|tax_invoice|credit_note),
 * policy_type (underwriting|inward|both), person (all|customer|entered_by), person_search, from, to (Y-m-d, inclusive).
 */
class IrdSalesRegister
{
    public const COLUMNS = [
        'fiscal_year', 'bill_type', 'bill_no', 'ref_bill_no', 'customer_name', 'customer_pan', 'bill_date', 'nep_bill_date',
        'amount', 'discount', 'taxable_amount', 'tax_amount', 'total_amount', 'sync_with_ird', 'is_bill_printed',
        'is_bill_active', 'printed_time', 'entered_by', 'printed_by', 'is_realtime', 'payment_method',
        'vat_refund_amount', 'transaction_id', 'reason_for_return', 'branch',
    ];

    /** policies.document_type values the Inward Facultative screen saves. */
    public const INWARD_DOCUMENT_TYPES = ['inward', '51', '52', '53', '54', '55', '56'];

    private const CHUNK = 1000;

    public function __construct(private PremiumComponentExtractor $extractor) {}

    public function rows(array $filters): Collection
    {
        $vatBill = $filters['vat_bill'] ?? 'both';
        $rows = collect()
            ->concat($vatBill === 'credit_note' ? [] : $this->invoiceRows($filters))
            ->concat($vatBill === 'tax_invoice' ? [] : $this->creditNoteRows($filters));

        return $this->sorted($rows);
    }

    private function invoiceRows(array $filters): Collection
    {
        $query = DB::table('tax_invoices as ti')
            ->join('policies as p', 'p.id', '=', 'ti.policy_id')
            ->leftJoin('clients as c', 'c.id', '=', 'p.client_id')
            ->leftJoin('client_kyc_details as k', 'k.client_id', '=', 'c.id')
            ->leftJoin('branches as b', 'b.id', '=', 'ti.branch_id')
            ->leftJoin('fiscal_years as fy', 'fy.id', '=', 'ti.fiscal_year_id')
            // Invoices generated before tax_invoices.created_by existed fall back to the policy's creator.
            ->leftJoin('users as eu', 'eu.id', '=', DB::raw('COALESCE(ti.created_by, p.created_by)'))
            ->whereNull('p.deleted_at')
            // Refund and cancellation policies are reversed by their credit note only; an invoice on them would count the reversal twice.
            ->where(fn ($q) => $q->whereNull('p.policy_type')->orWhereNotIn('p.policy_type', Policy::REVERSAL_POLICY_TYPES))
            ->where(fn ($q) => $q->whereNull('p.endorsement_type')->orWhereNotIn('p.endorsement_type', Policy::REVERSAL_ENDORSEMENT_TYPES))
            ->where('ti.fiscal_year_id', $filters['fiscal_year_id'])
            ->select([
                'ti.id', 'ti.policy_id', 'ti.invoice_no', 'ti.policy_no', 'ti.created_at', 'ti.total_amount',
                'ti.is_synced_with_ird', 'ti.is_realtime', 'ti.ird_transaction_id',
                'p.document_type', 'p.policy_summary', 'p.policy_data',
                'c.c_name', 'k.pan_vat_no', 'b.branch_name_english', 'fy.fiscal_year', 'eu.name as entered_by',
            ]);
        $this->applyCommonFilters($query, $filters, 'ti.branch_id', 'ti.created_at');

        $invoices = $query->get();
        $prints = $this->firstPrints('tax_invoice_print_histories', $invoices->pluck('policy_id'));
        $methods = $this->paymentMethods($invoices->pluck('id'));
        $credited = $this->creditedBills($invoices->pluck('policy_no')->filter());

        return $invoices->map(function ($ti) use ($prints, $methods, $credited) {
            $summary = $this->summary($ti);
            $amount = $this->amount($summary, 'premium_total');
            $print = $prints[$ti->policy_id] ?? null;
            $billDate = Carbon::parse($ti->created_at)->format('Y-m-d');

            return [
                'fiscal_year' => $ti->fiscal_year,
                'bill_type' => 'Tax Invoice',
                'bill_no' => $ti->invoice_no,
                'ref_bill_no' => null,
                'customer_name' => $ti->c_name,
                'customer_pan' => $ti->pan_vat_no,
                'bill_date' => $billDate,
                'nep_bill_date' => NepaliDate::format($billDate),
                'amount' => $amount,
                'discount' => 0.0,
                'taxable_amount' => $amount,
                'tax_amount' => $this->amount($summary, 'vat'),
                // Inward invoices saved without a summary stored 0 here; their total comes from the derived summary.
                'total_amount' => round((float) $ti->total_amount, 2) ?: $this->amount($summary, 'total'),
                'sync_with_ird' => (bool) $ti->is_synced_with_ird,
                'is_bill_printed' => $print !== null,
                'is_bill_active' => !isset($credited[$ti->invoice_no]),
                'printed_time' => $print ? Carbon::parse($print->printed_at)->format('Y-m-d H:i:s') : null,
                'entered_by' => $ti->entered_by,
                'printed_by' => $print?->name,
                'is_realtime' => (bool) $ti->is_realtime,
                'payment_method' => $methods[$ti->id] ?? null,
                'vat_refund_amount' => 0.0,
                'transaction_id' => $ti->ird_transaction_id,
                'reason_for_return' => null,
                'branch' => $ti->branch_name_english,
                '_kind' => 0,
            ];
        });
    }

    /** Credit notes are policy_documents rows of a saved refund/cancellation policy. */
    private function creditNoteRows(array $filters): Collection
    {
        $query = DB::table('policy_documents as pd')
            ->join('policies as p', 'p.id', '=', 'pd.policy_id')
            ->leftJoin('clients as c', 'c.id', '=', 'p.client_id')
            ->leftJoin('client_kyc_details as k', 'k.client_id', '=', 'c.id')
            ->leftJoin('branches as b', 'b.id', '=', 'p.branch_id')
            ->leftJoin('fiscal_years as fy', 'fy.id', '=', 'p.fiscal_year_id')
            ->leftJoin('users as eu', 'eu.id', '=', 'pd.created_by')
            ->where('pd.document_type', 'credit_note')
            ->whereNull('p.deleted_at')
            ->whereNotNull('p.credit_note_generated_at')
            ->where('p.fiscal_year_id', $filters['fiscal_year_id'])
            ->select([
                'pd.id', 'pd.policy_id', 'pd.document_no', 'pd.is_synced_with_ird', 'pd.is_realtime', 'pd.ird_transaction_id',
                'p.policy_number', 'p.policy_type', 'p.credit_note_generated_at', 'p.document_type', 'p.policy_summary', 'p.policy_data',
                'c.c_name', 'k.pan_vat_no', 'b.branch_name_english', 'fy.fiscal_year', 'eu.name as entered_by',
            ]);
        $this->applyCommonFilters($query, $filters, 'p.branch_id', 'p.credit_note_generated_at');

        $notes = $query->get();
        $prints = $this->firstPrints('credit_note_print_histories', $notes->pluck('policy_id'));
        $refs = $this->refBills($notes);

        return $notes->map(function ($cn, $index) use ($prints, $refs) {
            $summary = $this->summary($cn);
            $amount = $this->negative($this->amount($summary, 'premium_total'));
            $print = $prints[$cn->policy_id] ?? null;
            $billDate = Carbon::parse($cn->credit_note_generated_at)->format('Y-m-d');

            return [
                'fiscal_year' => $cn->fiscal_year,
                'bill_type' => 'Credit Note',
                'bill_no' => $cn->document_no,
                'ref_bill_no' => $refs[$index],
                'customer_name' => $cn->c_name,
                'customer_pan' => $cn->pan_vat_no,
                'bill_date' => $billDate,
                'nep_bill_date' => NepaliDate::format($billDate),
                'amount' => $amount,
                'discount' => 0.0,
                'taxable_amount' => $amount,
                'tax_amount' => $this->negative($this->amount($summary, 'vat')),
                'total_amount' => $this->negative($this->amount($summary, 'total')),
                'sync_with_ird' => (bool) $cn->is_synced_with_ird,
                'is_bill_printed' => $print !== null,
                'is_bill_active' => true,
                'printed_time' => $print ? Carbon::parse($print->printed_at)->format('Y-m-d H:i:s') : null,
                'entered_by' => $cn->entered_by,
                'printed_by' => $print?->name,
                'is_realtime' => (bool) $cn->is_realtime,
                'payment_method' => null,
                'vat_refund_amount' => 0.0,
                'transaction_id' => $cn->ird_transaction_id,
                'reason_for_return' => $cn->policy_type === 'cancellation_policy' ? 'Policy cancellation' : 'Premium refund',
                'branch' => $cn->branch_name_english,
                '_kind' => 1,
            ];
        });
    }

    /** Invoice numbers some saved credit note points at (whatever the report's filters), as invoice_no => true. */
    private function creditedBills(Collection $policyNumbers): array
    {
        $notes = collect();
        foreach ($policyNumbers->unique()->chunk(self::CHUNK) as $numbers) {
            $notes = $notes->concat(DB::table('policy_documents as pd')
                ->join('policies as p', 'p.id', '=', 'pd.policy_id')
                ->where('pd.document_type', 'credit_note')
                ->whereNull('p.deleted_at')
                ->whereNotNull('p.credit_note_generated_at')
                ->whereIn('p.policy_number', $numbers->values())
                ->get(['p.policy_number', 'p.credit_note_generated_at']));
        }

        return array_fill_keys(array_filter($this->refBills($notes->values())), true);
    }

    /**
     * The bill each credit note reverses: the latest tax invoice of the same policy number issued on or
     * before the credit note (a policy number can carry fresh and endorsement invoices). Keys follow $notes.
     */
    private function refBills(Collection $notes): array
    {
        $invoices = collect();
        foreach ($notes->pluck('policy_number')->filter()->unique()->chunk(self::CHUNK) as $numbers) {
            $invoices = $invoices->concat(DB::table('tax_invoices as ti')
                ->join('policies as p', 'p.id', '=', 'ti.policy_id')
                ->whereNull('p.deleted_at')
                ->whereIn('ti.policy_no', $numbers->values())
                ->orderBy('ti.created_at')->orderBy('ti.id')
                ->get(['ti.policy_no', 'ti.invoice_no', 'ti.created_at']));
        }
        $byNumber = $invoices->groupBy('policy_no');

        return $notes->map(function ($note) use ($byNumber) {
            $issued = Carbon::parse($note->credit_note_generated_at);

            return ($byNumber[$note->policy_number] ?? collect())
                ->filter(fn ($invoice) => Carbon::parse($invoice->created_at)->lte($issued))
                ->last()?->invoice_no;
        })->all();
    }

    /** Branch, date range, policy type and person filters shared by invoices and credit notes. */
    private function applyCommonFilters(Builder $query, array $filters, string $branchColumn, string $dateColumn): void
    {
        $query
            ->when($filters['branch_id'] ?? null, fn ($q, $branch) => $q->where($branchColumn, $branch))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate($dateColumn, '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate($dateColumn, '<=', $to));

        match ($filters['policy_type'] ?? 'underwriting') {
            'inward' => $query->whereIn('p.document_type', self::INWARD_DOCUMENT_TYPES),
            'both' => null,
            default => $query->where(fn ($q) => $q->whereNull('p.document_type')->orWhereNotIn('p.document_type', self::INWARD_DOCUMENT_TYPES)),
        };

        $search = trim((string) ($filters['person_search'] ?? ''));
        if ($search === '') {
            return;
        }
        $like = "%{$search}%";
        match ($filters['person'] ?? 'all') {
            'customer' => $query->where(fn ($q) => $q->where('c.c_name', 'like', $like)->orWhere('k.pan_vat_no', 'like', $like)),
            'entered_by' => $query->where('eu.name', 'like', $like),
            default => null,
        };
    }

    /** Earliest print per policy: policy_id => {printed_at, name}. */
    private function firstPrints(string $table, Collection $policyIds): array
    {
        $prints = [];
        foreach ($policyIds->unique()->chunk(self::CHUNK) as $ids) {
            DB::table("{$table} as h")
                ->leftJoin('users as u', 'u.id', '=', 'h.printed_by')
                ->whereIn('h.policy_id', $ids->values())
                ->orderBy('h.printed_at')->orderBy('h.id')
                ->get(['h.policy_id', 'h.printed_at', 'u.name'])
                ->each(function ($print) use (&$prints) {
                    $prints[$print->policy_id] ??= $print;
                });
        }

        return $prints;
    }

    /** tax_invoice_id => distinct payment methods, or the collection's payment mode when it has no payment rows. */
    private function paymentMethods(Collection $invoiceIds): array
    {
        $methods = [];
        foreach ($invoiceIds->chunk(self::CHUNK) as $ids) {
            DB::table('premium_collections as pc')
                ->leftJoin('premium_collection_payments as pcp', 'pcp.premium_collection_id', '=', 'pc.id')
                ->whereIn('pc.tax_invoice_id', $ids->values())
                ->orderBy('pcp.id')
                ->get(['pc.tax_invoice_id', 'pc.payment_mode', 'pcp.method'])
                ->groupBy('tax_invoice_id')
                ->each(function (Collection $payments, $invoiceId) use (&$methods) {
                    $listed = $payments->pluck('method')->filter()->unique()->values();
                    $methods[$invoiceId] = $listed->isNotEmpty() ? $listed->implode(', ') : $payments->first()->payment_mode;
                });
        }

        return $methods;
    }

    private function summary(object $row): array
    {
        $summary = json_decode($row->policy_summary ?: '{}', true) ?: [];
        if (isset($summary['total']['amount']) || !in_array((string) $row->document_type, self::INWARD_DOCUMENT_TYPES, true)) {
            return $summary;
        }

        $policy = (new Policy)->setRawAttributes([
            'document_type' => $row->document_type,
            'policy_summary' => $row->policy_summary,
            'policy_data' => $row->policy_data,
        ]);

        return $this->extractor->summaryForPolicy($policy);
    }

    /** Credit notes reverse sales: always negative, whichever sign the refund policy was saved with. */
    private function negative(float $amount): float
    {
        return $amount == 0 ? 0.0 : -abs($amount);
    }

    private function amount(array $summary, string $key): float
    {
        return round((float) ($summary[$key]['amount'] ?? 0), 2);
    }

    /** By bill date, tax invoices before credit notes on the same day, then bill number. */
    private function sorted(Collection $rows): Collection
    {
        return $rows
            ->sort(fn ($a, $b) => [$a['bill_date'], $a['_kind'], $a['bill_no']] <=> [$b['bill_date'], $b['_kind'], $b['bill_no']])
            ->map(fn ($row) => array_diff_key($row, ['_kind' => true]))
            ->values();
    }
}
