<?php

namespace App\Services\Accounting;

use App\Models\Account\AccountHeadMapping;
use App\Models\Account\TransactionEntry;
use App\Models\Account\TransactionType;
use App\Models\FiscalYear;
use Illuminate\Support\Facades\DB;

/**
 * Posts the receipt voucher (RV) for a premium collection, dated the collection date,
 * numbered RV-{Ymd}-{serial}, in the caller's transaction. A tax invoice is collected
 * once, so a policy has at most one RV.
 */
class ReceiptVoucherPoster
{
    public function __construct(
        private readonly VoucherNumber $voucherNumber,
        private readonly BankReconciliationService $reconciliation,
    ) {}

    /**
     * @throws PolicyVoucherException when the voucher can't be built
     */
    public function post(int $collectionId, ?int $userId): TransactionEntry
    {
        $collection = DB::table('premium_collections')->where('id', $collectionId)->first()
            ?? throw new PolicyVoucherException(['Premium collection not found.']);
        $policy = DB::table('policies')->where('id', $collection->policy_id)->first(['id', 'policy_number', 'department_id', 'client_id']);
        $invoice = DB::table('tax_invoices')->where('id', $collection->tax_invoice_id)->first(['invoice_no', 'total_amount']);

        $type = TransactionType::query()->findOrFail(TransactionType::idForSlug(TransactionType::RECEIPT_VOUCHER));
        $existing = TransactionEntry::query()
            ->where('policy_id', $policy->id)
            ->where('transaction_type_id', $type->id)
            ->first();
        if ($existing) {
            return $existing;
        }

        $payments = DB::table('premium_collection_payments')
            ->where('premium_collection_id', $collection->id)
            ->orderBy('id')
            ->get(['method', 'amount', 'cheque_number', 'bank', 'bank_account_number'])
            ->map(fn ($p) => (array) $p)
            ->all();
        $depositAdjusted = (float) DB::table('deposit_adjustments')->where('premium_collection_id', $collection->id)->sum('amount');
        $bankLedgerId = $collection->bank_account_id
            ? DB::table('bank_accounts')->where('id', $collection->bank_account_id)->value('chart_of_account_id')
            : null;

        $lines = ReceiptVoucherBuilder::lines(
            invoiceTotal: (float) $invoice->total_amount,
            payments: $payments,
            depositAdjusted: $depositAdjusted,
            bankLedgerId: $bankLedgerId ? (int) $bankLedgerId : null,
            clientId: $collection->client_id ?? $policy->client_id,
            mappings: AccountHeadMapping::forVoucher(AccountHeadMapping::VOUCHER_COLLECTION, $policy->department_id)->get(),
            departmentId: $policy->department_id,
            className: DB::table('departments')->where('id', $policy->department_id)->value('name'),
        );

        $date = substr((string) $collection->collection_date, 0, 10);
        $rows = array_map(fn (VoucherLine $l) => $l->toTransactionAttributes(), $lines);
        $this->reconciliation->guardVoucher(null, $rows, $date);

        $entry = TransactionEntry::create([
            'user_id' => $userId ?? $collection->created_by,
            'vendor_id' => null,
            'policy_id' => $policy->id,
            'client_id' => $collection->client_id ?? $policy->client_id,
            'transaction_type_id' => $type->id,
            'fiscal_year_id' => FiscalYear::idForDate($date) ?? $collection->fiscal_year_id,
            'voucher_no' => $this->voucherNumber->reserve($type->voucherPrefix(), $date),
            'transaction_date' => $date,
            'description' => sprintf(
                'Receipt %s for policy %s, tax invoice %s',
                $collection->receipt_no,
                $policy->policy_number ?: "#{$policy->id}",
                $invoice->invoice_no,
            ),
        ]);
        foreach ($rows as $row) {
            $entry->transactions()->create($row);
        }

        return $entry;
    }
}
