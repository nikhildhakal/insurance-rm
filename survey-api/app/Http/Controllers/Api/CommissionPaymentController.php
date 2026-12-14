<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FiscalYear;
use App\Models\User;
use App\Services\Accounting\CommissionRegister;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Agency commission payment: what is payable, saving a commission voucher, the paid statement, and the filter lists. */
class CommissionPaymentController extends Controller
{
    public function __construct(private readonly CommissionRegister $register) {}

    public function payable(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->register->payable($this->filters($request))]);
    }

    /** Statement of paid commission; `summary=1` gives one row per commission voucher. */
    public function index(Request $request): JsonResponse
    {
        $extra = $request->validate(['voucher_no' => ['nullable', 'string', 'max:100'], 'summary' => ['nullable', 'boolean']]);
        $rows = $this->register->paid($this->filters($request) + $extra);

        return response()->json([
            'data' => ($extra['summary'] ?? false) ? $this->register->summarize($rows) : $rows,
            'totals' => $this->register->totals($rows),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'policy_ids' => ['required', 'array', 'min:1'],
            'policy_ids.*' => ['integer', 'distinct'],
            'payment_date' => ['required', 'date_format:Y-m-d'],
        ]);
        $payment = $this->register->pay($data['policy_ids'], $data['payment_date'], $request->user()->id, $request->user()->pinnedBranchId());

        return response()->json($payment->only(['id', 'voucher_no', 'total_commission', 'total_tds', 'total_net']), 201);
    }

    public function options(Request $request): JsonResponse
    {
        $pinned = $request->user()->pinnedBranchId();
        $lines = $this->register->agentLines()
            ->join('policies as p', 'p.id', '=', 'te.policy_id')
            ->when($pinned, fn ($q) => $q->where('p.branch_id', $pinned))
            ->get(['t.party_id', 'p.policy_data']);
        $officers = $lines->map(fn ($line) => json_decode($line->policy_data ?: '{}', true)['development_officer'] ?? null)
            ->filter(fn ($id) => is_numeric($id));
        $users = fn ($ids) => DB::table('users')->whereNull('deleted_at')->whereIn('id', $ids->unique()->values())->orderBy('name')->get(['id', 'name']);
        $agentIds = $lines->pluck('party_id')->merge(
            User::query()->whereHas('roles', fn ($q) => $q->where('name', 'agent'))->pluck('id'));
        $agents = User::query()->whereIn('id', $agentIds->unique()->values())
            ->orderBy('name')->get(['id', 'name', 'agency_profile'])
            ->map(fn (User $agent) => [
                'id' => $agent->id,
                'name' => $agent->name,
                'associated_field_officer' => $agent->agency_profile['associated_field_officer'] ?? null,
            ]);

        return response()->json([
            'fiscal_years' => FiscalYear::query()->orderByDesc('start_date')->get(['id', 'fiscal_year', 'start_date', 'end_date', 'is_default']),
            'branches' => DB::table('branches')->where('disabled', false)->whereNull('deleted_at')
                ->when($pinned, fn ($q) => $q->where('id', $pinned))
                ->orderBy('branch_name_english')->get(['id', 'branch_name_english as name']),
            'field_officers' => $users($officers),
            // Everyone in Agency Management, plus anyone with commission who has since lost the role.
            'agents' => $agents,
            'voucher_numbers' => DB::table('commission_payments')
                ->when($pinned, fn ($q) => $q->where('branch_id', $pinned))
                ->orderByDesc('id')->pluck('voucher_no'),
            'pinned_branch_id' => $pinned,
        ]);
    }

    private function filters(Request $request): array
    {
        $filters = $request->validate([
            'fiscal_year_id' => ['nullable', 'integer'],
            'branch_id' => ['nullable', 'integer'],
            'field_officer_id' => ['nullable', 'integer'],
            'agent_id' => ['nullable', 'integer'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'date_basis' => ['nullable', Rule::in(['vat_date', 'receipt_date'])],
            'order_by' => ['nullable', Rule::in(['vat_bill_no', 'vat_date', 'receipt_no', 'receipt_date', 'document_no', 'insured_name'])],
        ]);
        // Branch users only ever see their own branch.
        if ($pinned = $request->user()->pinnedBranchId()) {
            $filters['branch_id'] = $pinned;
        }

        return $filters;
    }
}
