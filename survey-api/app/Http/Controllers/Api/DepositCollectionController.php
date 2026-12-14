<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FiscalYear;
use App\Services\Accounting\DepositVoucherPoster;
use App\Services\Accounting\PolicyVoucherException;
use App\Services\DocumentNumberService;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DepositCollectionController extends Controller
{
    private function base()
    {
        return DB::table('deposit_collections as d')
            ->leftJoin('clients as c', 'c.id', '=', 'd.client_id')
            ->leftJoin('fiscal_years as f', 'f.id', '=', 'd.fiscal_year_id')
            ->select('d.*', 'c.c_name as client_name', 'c.code as client_code', 'f.fiscal_year',
                DB::raw('(d.amount - d.used_amount - d.refunded_amount) as remaining'));
    }

    /** List deposits; with receipt_no (+fiscal_year_id) it is the lookup used when adjusting against a premium. */
    public function index(Request $request)
    {
        $q = $this->base();
        // Lists this client's deposits first without hiding other clients'.
        if ($v = (int) $request->query('prefer_client_id')) $q->orderByRaw('case when d.client_id = ? then 0 else 1 end', [$v]);
        $q->orderByDesc('d.id');
        if ($v = $request->query('client_id')) $q->where('d.client_id', $v);
        if ($v = $request->query('fiscal_year_id')) $q->where('d.fiscal_year_id', $v);
        if ($request->boolean('available')) $q->whereRaw('(d.amount - d.used_amount - d.refunded_amount) > 0');
        if ($v = trim((string) $request->query('receipt_no'))) $q->where('d.receipt_no', $v);
        // Accepts the full receipt number or only its sequence (e.g. "2" for DCR/000002/2083-084).
        if (($v = trim((string) $request->query('receipt'))) !== '') {
            if (ctype_digit($v)) {
                $length = (int) DB::table('numbering_settings')->where('type', 'deposit_collection')->value('sequence_length') ?: 6;
                $q->where('d.receipt_no', 'like', '%' . str_pad(ltrim($v, '0'), $length, '0', STR_PAD_LEFT) . '%');
            } else {
                $q->where('d.receipt_no', $v);
            }
        }
        if ($v = trim((string) $request->query('search'))) {
            $q->where(fn ($w) => $w->where('d.receipt_no', 'like', "%$v%")->orWhere('c.c_name', 'like', "%$v%")->orWhere('c.code', 'like', "%$v%"));
        }

        $page = $q->paginate(max(1, min((int) $request->query('per_page', 25), 100)));

        if ($request->boolean('with_history')) {
            $history = DB::table('deposit_adjustments as a')
                ->leftJoin('premium_collections as p', 'p.id', '=', 'a.premium_collection_id')
                ->leftJoin('policies as po', 'po.id', '=', 'p.policy_id')
                ->whereIn('a.deposit_collection_id', collect($page->items())->pluck('id'))
                ->orderBy('a.id')
                ->get(['a.id', 'a.deposit_collection_id', 'a.amount', 'a.created_at', 'p.receipt_no', 'p.collection_date', 'po.policy_number'])
                ->groupBy('deposit_collection_id');
            foreach ($page->items() as $item) $item->adjustments = $history->get($item->id, collect())->values();
        }

        return response()->json($page);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'client_id' => 'required|integer|exists:clients,id',
            'date' => 'required|date',
            'payment_mode' => 'required|string|max:100',
            'amount' => 'required|numeric|gt:0',
            'bank_account_id' => 'required|integer|exists:bank_accounts,id',
            'remarks' => 'nullable|string|max:1000',
            'cheque_number' => 'nullable|string|max:255|required_if:payment_mode,Cheque',
            'cheque_date' => 'nullable|date|required_if:payment_mode,Cheque',
            'bank' => 'nullable|string|max:255|required_if:payment_mode,Cheque,Bank Advice',
            'bank_account_number' => 'nullable|string|max:255|required_if:payment_mode,Cheque,Bank Advice',
            'bank_account_name' => 'nullable|string|max:255|required_if:payment_mode,Cheque,Bank Advice',
            'first_name' => 'nullable|string|max:255', 'middle_name' => 'nullable|string|max:255', 'last_name' => 'nullable|string|max:255',
            'gender' => 'nullable|string|max:20', 'contact' => 'nullable|string|max:255', 'address' => 'nullable|string|max:255',
            'citizenship_no' => 'nullable|string|max:255', 'occupation' => 'nullable|string|max:255', 'father_name' => 'nullable|string|max:255',
        ]);
        $bankLike = in_array($d['payment_mode'], ['Cheque', 'Bank Advice'], true);
        $isCheque = $d['payment_mode'] === 'Cheque';

        return DB::transaction(function () use ($d, $request, $bankLike, $isCheque) {
            $fy = FiscalYear::where('is_default', true)->value('id');
            $branch = $request->user()->branch_id ?? null;
            $receipt = app(DocumentNumberService::class)->next('deposit_collection', 'DCR', $branch, $fy);
            $id = DB::table('deposit_collections')->insertGetId([
                'receipt_no' => $receipt, 'client_id' => $d['client_id'], 'branch_id' => $branch, 'fiscal_year_id' => $fy,
                'deposit_date' => $d['date'], 'payment_mode' => $d['payment_mode'], 'bank_account_id' => $d['bank_account_id'],
                'amount' => $d['amount'], 'remarks' => $d['remarks'] ?? null,
                'cheque_number' => $isCheque ? $d['cheque_number'] : null, 'cheque_date' => $isCheque ? $d['cheque_date'] : null,
                'bank' => $bankLike ? $d['bank'] : null, 'bank_account_number' => $bankLike ? $d['bank_account_number'] : null,
                'bank_account_name' => $bankLike ? $d['bank_account_name'] : null,
                'first_name' => $d['first_name'] ?? null, 'middle_name' => $d['middle_name'] ?? null, 'last_name' => $d['last_name'] ?? null,
                'gender' => $d['gender'] ?? null, 'contact' => $d['contact'] ?? null, 'address' => $d['address'] ?? null,
                'citizenship_no' => $d['citizenship_no'] ?? null, 'occupation' => $d['occupation'] ?? null, 'father_name' => $d['father_name'] ?? null,
                'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->postVoucher(fn (DepositVoucherPoster $poster) => $poster->postReceived($id, $request->user()->id));

            return response()->json($this->base()->where('d.id', $id)->first(), 201);
        });
    }

    /** Refund (part of) the unused balance. Deposits cannot be cancelled. */
    public function refund(Request $request, int $id)
    {
        $d = $request->validate(['amount' => 'required|numeric|gt:0']);

        return DB::transaction(function () use ($d, $id, $request) {
            $dep = DB::table('deposit_collections')->where('id', $id)->lockForUpdate()->first();
            abort_unless($dep, 404, 'Deposit not found.');
            abort_if($d['amount'] > $dep->amount - $dep->used_amount - $dep->refunded_amount, 422, 'Refund exceeds the remaining balance.');
            DB::table('deposit_collections')->where('id', $id)->update(['refunded_amount' => $dep->refunded_amount + $d['amount'], 'updated_at' => now()]);
            // Refunds record no date or bank: the PV is dated today and paid from the deposit's bank.
            $this->postVoucher(fn (DepositVoucherPoster $poster) => $poster->postRefund($id, (float) $d['amount'], $request->user()?->id, now()->format('Y-m-d')));

            return response()->json($this->base()->where('d.id', $id)->first());
        });
    }

    /** Posts the deposit voucher; if it can't be built, the whole request is rolled back. */
    private function postVoucher(callable $post): void
    {
        try {
            $post(app(DepositVoucherPoster::class));
        } catch (PolicyVoucherException $e) {
            throw ValidationException::withMessages([
                'deposit_voucher' => array_map(fn ($problem) => "Deposit voucher: {$problem}", $e->problems),
            ]);
        }
    }
}
