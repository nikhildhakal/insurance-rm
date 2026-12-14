<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account\BankAccount;
use App\Models\FiscalYear;
use App\Models\Policy;
use App\Services\Accounting\PolicyVoucherException;
use App\Services\Accounting\PremiumVoucherPoster;
use App\Services\Accounting\ReceiptVoucherPoster;
use App\Services\DocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PremiumCollectionController extends Controller
{
    /**
     * Returns the policy's tax invoice, creating it (with an auto-generated number) the first
     * time and posting the policy's premium voucher with it. Callers run this inside a DB
     * transaction, so a voucher that can't be built leaves no invoice behind.
     */
    public static function ensureTaxInvoice(object $policy): object
    {
        if (Policy::isReversal($policy->policy_type ?? null, $policy->endorsement_type ?? null)) {
            throw ValidationException::withMessages(['policy' => ['Refund and cancellation policies get a credit note, not a tax invoice.']]);
        }
        $existing = DB::table('tax_invoices')->where('policy_id', $policy->id)->first();
        if ($existing) {
            return $existing;
        }
        $fy = $policy->fiscal_year_id ?: FiscalYear::where('is_default', true)->value('id');
        $summary = json_decode($policy->policy_summary ?: '{}', true) ?: [];
        $no = app(DocumentNumberService::class)->next('tax_invoice', 'TI', $policy->branch_id, $fy);
        $id = DB::table('tax_invoices')->insertGetId([
            'policy_id' => $policy->id, 'client_id' => $policy->client_id, 'branch_id' => $policy->branch_id,
            'fiscal_year_id' => $fy, 'invoice_no' => $no, 'document_no' => $policy->document_no,
            'policy_no' => $policy->policy_number, 'total_amount' => $summary['total']['amount'] ?? 0,
            'created_by' => auth()->id(),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        try {
            app(PremiumVoucherPoster::class)->post($policy->id, auth()->id(), now()->format('Y-m-d'), $no, $fy);
        } catch (PolicyVoucherException $e) {
            throw ValidationException::withMessages([
                'premium_voucher' => array_map(fn ($problem) => "Premium voucher: {$problem}", $e->problems),
            ]);
        }

        return DB::table('tax_invoices')->find($id);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'tax_invoice_id' => 'required|integer|exists:policies,id', // the row id is the policy id
            'date' => 'required|date',
            'first_name' => 'nullable|string|max:255', 'middle_name' => 'nullable|string|max:255', 'last_name' => 'nullable|string|max:255',
            'gender' => 'nullable|string|max:20', 'contact' => 'nullable|string|max:255', 'address' => 'nullable|string|max:255',
            'citizenship_no' => 'nullable|string|max:255', 'occupation' => 'nullable|string|max:255', 'father_name' => 'nullable|string|max:255',
            'with_tax_invoice' => 'nullable|boolean',
            'payments' => 'present|array',
            'payments.*.method' => 'required|string|max:100',
            'payments.*.amount' => 'required|numeric|gt:0',
            'payments.*.cheque_number' => 'nullable|string|max:255',
            'payments.*.cheque_date' => 'nullable|date',
            'payments.*.bank' => 'nullable|string|max:255',
            'payments.*.bank_account_number' => 'nullable|string|max:255',
            'payments.*.bank_account_name' => 'nullable|string|max:255',
            'adjust_amount' => 'nullable|numeric|min:0',
            'deposit_collection_id' => 'nullable|required_with:adjust_amount|integer|exists:deposit_collections,id',
            'deposit_bank' => 'required|exists:bank_accounts,id',
            'cheque_number' => 'nullable|string|max:255', 'cheque_date' => 'nullable|date',
        ]);

        if (! $d['payments'] && ! ((float) ($d['adjust_amount'] ?? 0) > 0)) {
            throw ValidationException::withMessages(['payments' => 'Enter a payment amount.']);
        }

        foreach ($d['payments'] as $i => $p) {
            if (in_array($p['method'], ['Cheque', 'Bank Advice'], true)) {
                foreach (['bank' => 'Bank', 'bank_account_number' => 'Bank Account Number', 'bank_account_name' => 'Bank Account Name'] as $k => $label) {
                    if (blank($p[$k] ?? null)) throw ValidationException::withMessages(["payments.$i.$k" => "$label is required for {$p['method']}."]);
                }
            }
            if ($p['method'] === 'Cheque' && (blank($p['cheque_number'] ?? null) || blank($p['cheque_date'] ?? null))) {
                throw ValidationException::withMessages(["payments.$i.cheque_number" => 'Cheque number and date are required.']);
            }
        }

        return DB::transaction(function () use ($d, $request) {
            $policy = DB::table('policies')->whereNull('deleted_at')->whereNotNull('verified_at')->where('id', $d['tax_invoice_id'])->lockForUpdate()->first();
            abort_unless($policy, 404, 'Approved policy not found.');
            $invoice = self::ensureTaxInvoice($policy);
            abort_if(DB::table('premium_collections')->where('tax_invoice_id', $invoice->id)->exists(), 422, 'Premium already collected for this tax invoice.');
            $fy = FiscalYear::where('is_default', true)->value('id') ?: $invoice->fiscal_year_id;
            $dep = null;
            $adjust = (float) ($d['adjust_amount'] ?? 0);
            $d['adjust_amount'] = $adjust;
            $paid = round(collect($d['payments'])->sum('amount'), 2);
            $received = round($paid + $adjust, 2);
            $premium = (float) $invoice->total_amount;
            $misc = round($premium - $received, 2);
            abort_if(abs($misc) > 5, 422, 'Amount received must match the premium within Rs. 5.');
            $d['amount'] = $received;
            $d['cash'] = $paid;
            $methods = collect($d['payments'])->pluck('method')->unique();
            $d['payment_mode'] = mb_substr($methods->count() > 1 ? 'Multiple' : ($methods->first() ?? 'Deposit'), 0, 30);
            $cheque = collect($d['payments'])->first(fn ($p) => ! empty($p['cheque_number']));
            $d['cheque_number'] = $cheque['cheque_number'] ?? null;
            $d['cheque_date'] = $cheque['cheque_date'] ?? null;
            if ($adjust > 0) {
                $dep = DB::table('deposit_collections')->where('id', $d['deposit_collection_id'])->lockForUpdate()->first();
                abort_if($d['adjust_amount'] > $dep->amount - $dep->used_amount - $dep->refunded_amount, 422, 'Deposit balance is not enough.');
            }
            $receipt = app(DocumentNumberService::class)->next('premium_collection', 'PPR', $policy->branch_id, $fy);
            $bank = ! empty($d['deposit_bank']) ? BankAccount::find($d['deposit_bank']) : null;
            $id = DB::table('premium_collections')->insertGetId([
                'receipt_no' => $receipt, 'tax_invoice_id' => $invoice->id, 'policy_id' => $policy->id,
                'client_id' => $policy->client_id, 'branch_id' => $policy->branch_id, 'fiscal_year_id' => $fy,
                'collection_date' => $d['date'],
                'first_name' => $d['first_name'] ?? null, 'middle_name' => $d['middle_name'] ?? null, 'last_name' => $d['last_name'] ?? null,
                'gender' => $d['gender'] ?? null, 'contact' => $d['contact'] ?? null, 'address' => $d['address'] ?? null,
                'citizenship_no' => $d['citizenship_no'] ?? null, 'occupation' => $d['occupation'] ?? null, 'father_name' => $d['father_name'] ?? null,
                'cash' => $d['cash'] ?? null, 'payment_mode' => $d['payment_mode'], 'amount' => $d['amount'],
                'bank_account_id' => $bank?->id, 'deposit_collection_id' => $dep?->id, 'cheque_number' => $d['cheque_number'] ?? null, 'cheque_date' => $d['cheque_date'] ?? null,
                'with_tax_invoice' => (bool) ($d['with_tax_invoice'] ?? false),
                'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($d['payments'] as $p) {
                DB::table('premium_collection_payments')->insert([
                    'premium_collection_id' => $id, 'method' => $p['method'], 'amount' => $p['amount'],
                    'cheque_number' => $p['cheque_number'] ?? null, 'cheque_date' => $p['cheque_date'] ?? null,
                    'bank' => $p['bank'] ?? null, 'bank_account_number' => $p['bank_account_number'] ?? null, 'bank_account_name' => $p['bank_account_name'] ?? null,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            if ($misc != 0) {
                DB::table('premium_collection_misc_adjustments')->insert([
                    'policy_id' => $policy->id, 'premium_collection_id' => $id, 'amount' => $misc,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            if ($dep) {
                DB::table('deposit_collections')->where('id', $dep->id)->update(['used_amount' => $dep->used_amount + $d['adjust_amount'], 'updated_at' => now()]);
                DB::table('deposit_adjustments')->insert([
                    'deposit_collection_id' => $dep->id, 'premium_collection_id' => $id, 'client_id' => $policy->client_id,
                    'amount' => $d['adjust_amount'], 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            try {
                app(ReceiptVoucherPoster::class)->post($id, $request->user()?->id);
            } catch (PolicyVoucherException $e) {
                throw ValidationException::withMessages([
                    'receipt_voucher' => array_map(fn ($problem) => "Receipt voucher: {$problem}", $e->problems),
                ]);
            }

            return response()->json(DB::table('premium_collections')->find($id), 201);
        });
    }
}
