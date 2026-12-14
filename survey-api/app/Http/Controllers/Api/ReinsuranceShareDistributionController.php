<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReinsuranceCalculation;
use App\Models\ReinsuranceDistribution;
use App\Models\ReinsuranceShareDistribution;
use App\Models\Policy;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class ReinsuranceShareDistributionController extends Controller
{
    private const INWARD_POLICY_TYPES = [
        '51' => 'fresh_policy',
        '52' => 'renewal_policy',
        '53' => 'additional_policy',
        '54' => 'nil_endorsement',
        '55' => 'refund_policy',
        '56' => 'cancellation_policy',
    ];

    private const INWARD_NUMBERING_TYPES = [
        '51' => 'fresh_policy',
        '52' => 'renewal_policy',
        '53' => 'endorsement',
        '54' => 'endorsement',
        '55' => 'endorsement',
        '56' => 'endorsement',
    ];

    public function destroyInwardPolicy(int $id)
    {
        $policy = Policy::whereKey($id)->whereIn('document_type', ['inward', '51', '52', '53', '54', '55', '56'])->firstOrFail();
        $policy->delete();
        return response()->json(['message' => 'Inward policy deleted.']);
    }

    public function updateInwardPolicy(Request $request, int $id)
    {
        $data = $request->validate([
            'department_id' => 'required|exists:departments,id', 'product_id' => 'required|exists:products,id', 'fiscal_year_id' => 'required|exists:fiscal_years,id',
            'client_id' => 'nullable|exists:clients,id', 'ceding_company_id' => 'nullable|exists:reinsurance_companies,id', 'parent_policy_id' => 'nullable|exists:policies,id',
            'document_type' => 'required|string|max:100', 'policy_number' => 'nullable|string|max:255', 'document_no' => 'nullable|string|max:255',
            'issue_date_ad' => 'nullable|date', 'policy_period_from' => 'nullable|date', 'policy_period_to' => 'nullable|date|after_or_equal:policy_period_from', 'fields' => 'required|array',
        ]);
        $policy = Policy::whereKey($id)->whereIn('document_type', ['inward', '51', '52', '53', '54', '55', '56'])->firstOrFail();
        abort_if($policy->tax_invoice_generated_at, 423, 'A VAT Bill has been generated for this inward policy; it is locked and cannot be modified.');
        $fields = $data['fields'];
        $policy->update([
            'department_id' => $data['department_id'], 'product_id' => $data['product_id'], 'fiscal_year_id' => $data['fiscal_year_id'], 'client_id' => $data['client_id'] ?? null,
            'parent_policy_id' => $data['parent_policy_id'] ?? null, 'policy_number' => $data['policy_number'] ?? null, 'document_no' => $data['document_no'] ?? null,
            'document_type' => $data['document_type'], 'policy_type' => self::INWARD_POLICY_TYPES[$data['document_type']] ?? $policy->policy_type,
            'issue_date_ad' => $data['issue_date_ad'] ?? null, 'policy_period_from' => $data['policy_period_from'] ?? null,
            'policy_period_to' => $data['policy_period_to'] ?? null, 'policy_data' => $fields + ['ceding_company_id' => $data['ceding_company_id'] ?? null],
            'policy_summary' => ['premium_total' => ['amount' => (float) ($fields['our_share_premium'] ?? 0)]], 'updated_by' => $request->user()?->id,
        ]);
        return response()->json($policy->fresh());
    }
    public function storeInwardPolicy(Request $request)
    {
        $data = $request->validate([
            'department_id' => 'required|exists:departments,id', 'product_id' => 'required|exists:products,id', 'fiscal_year_id' => 'required|exists:fiscal_years,id',
            'client_id' => 'nullable|exists:clients,id', 'ceding_company_id' => 'nullable|exists:reinsurance_companies,id', 'parent_policy_id' => 'nullable|exists:policies,id',
            'document_type' => 'required|string|in:51,52,53,54,55,56', 'policy_number' => 'nullable|string|max:255', 'document_no' => 'nullable|string|max:255',
            'auto_generate_policy_number' => 'nullable|boolean',
            'issue_date_ad' => 'nullable|date', 'policy_period_from' => 'nullable|date', 'policy_period_to' => 'nullable|date|after_or_equal:policy_period_from', 'fields' => 'required|array',
        ]);
        $fields = $data['fields'];
        $policyNumber = !empty($data['auto_generate_policy_number'])
            ? app(PolicyController::class)->generatePolicyNumber([
                'department_id' => $data['department_id'],
                'product_id' => $data['product_id'],
                'client_id' => $data['client_id'] ?? null,
                'policy_type' => self::INWARD_NUMBERING_TYPES[$data['document_type']],
            ], (int) $data['fiscal_year_id'])
            : ($data['policy_number'] ?? null);
        $documentNo = app(PolicyController::class)->generateInwardDocumentNumber([
            'department_id' => $data['department_id'],
            'product_id' => $data['product_id'],
            'client_id' => $data['client_id'] ?? null,
        ], (int) $data['fiscal_year_id'], $policyNumber, $data['document_type']);
        $policy = Policy::create([
            'department_id' => $data['department_id'], 'product_id' => $data['product_id'], 'fiscal_year_id' => $data['fiscal_year_id'], 'client_id' => $data['client_id'] ?? null,
            'parent_policy_id' => $data['parent_policy_id'] ?? null, 'policy_number' => $policyNumber, 'document_no' => $documentNo,
            'document_type' => $data['document_type'], 'policy_type' => self::INWARD_POLICY_TYPES[$data['document_type']], 'issue_date_ad' => $data['issue_date_ad'] ?? null,
            'policy_period_from' => $data['policy_period_from'] ?? null, 'policy_period_to' => $data['policy_period_to'] ?? null,
            'policy_data' => $fields + ['ceding_company_id' => $data['ceding_company_id'] ?? null], 'policy_summary' => ['premium_total' => ['amount' => (float) ($fields['our_share_premium'] ?? 0)]],
            'status' => 1, 'verified_at' => now(), 'created_by' => $request->user()?->id, 'updated_by' => $request->user()?->id,
        ]);
        $policy->forceFill(['verified_at' => now()])->save();
        return response()->json($policy->fresh(), 201);
    }
    public function index(Request $request)
    {
        return ReinsuranceShareDistribution::with([
            'company:id,company_name', 'brokerCompany:id,company_name',
            'department:id,name', 'product:id,product_name',
        ])
            ->when($request->filled('company_id'), fn ($q) => $q->where('company_id', $request->company_id))
            ->when($request->filled('department_id'), fn ($q) => $q->where('department_id', $request->department_id))
            ->when($request->filled('product_id'), fn ($q) => $q->where('product_id', $request->product_id))
            ->when($request->filled('year'), fn ($q) => $q->where('year', $request->year))
            ->when($request->filled('treaty_type'), fn ($q) => $q->where('treaty_type', $request->treaty_type))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->when($request->filled('distribution_type'), fn ($q) => $q->where('distribution_type', $request->distribution_type))
            ->latest()->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'company_id' => 'nullable|exists:reinsurance_companies,id',
            'treaty_type' => 'nullable|string|max:100',
            'department_id' => 'required|exists:departments,id',
            'product_id' => 'required|exists:products,id',
            'year' => 'nullable|string|max:20',
            'type' => 'nullable|string|max:50',
            'share_percent' => 'nullable|numeric|min:0|max:100',
            'commission_percent' => 'nullable|numeric|min:0|max:100',
            'broker_company_id' => 'nullable|exists:reinsurance_companies,id',
            'distribution_type' => 'nullable|string|max:50',
        ]);
        $data['created_by'] = $data['updated_by'] = $request->user()?->id;
        return response()->json(ReinsuranceShareDistribution::create($data)->load([
            'company:id,company_name', 'brokerCompany:id,company_name', 'department:id,name', 'product:id,product_name',
        ]), 201);
    }

    public function update(Request $request, ReinsuranceShareDistribution $reinsuranceShareDistribution)
    {
        $data = $request->validate([
            'company_id' => 'nullable|exists:reinsurance_companies,id',
            'treaty_type' => 'nullable|string|max:100',
            'department_id' => 'required|exists:departments,id',
            'product_id' => 'required|exists:products,id',
            'year' => 'nullable|string|max:20',
            'type' => 'nullable|string|max:50',
            'share_percent' => 'nullable|numeric|min:0|max:100',
            'commission_percent' => 'nullable|numeric|min:0|max:100',
            'broker_company_id' => 'nullable|exists:reinsurance_companies,id',
            'distribution_type' => 'nullable|string|max:50',
        ]);
        $data['updated_by'] = $request->user()?->id;
        $reinsuranceShareDistribution->update($data);
        return response()->json($reinsuranceShareDistribution->load([
            'company:id,company_name', 'brokerCompany:id,company_name', 'department:id,name', 'product:id,product_name',
        ]));
    }

    public function policies(Request $request)
    {
        $data = $request->validate([
            'search' => 'nullable|string|max:255',
            'department_id' => 'nullable|exists:departments,id',
            'product_id' => 'nullable|exists:products,id',
            'year' => 'nullable|string|max:20',
            'underwriting_year' => 'nullable|string|max:20',
            'nepali_month' => 'nullable|string|max:30',
            'branch_id' => 'nullable|exists:branches,id',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'document_type' => 'nullable|string|max:50',
            'policy_type' => 'nullable|string|max:50',
            'risk_type' => 'nullable|string|max:50',
            'motor_policy_type' => 'nullable|string|max:50',
            'status' => 'nullable|in:distributed,not_distributed',
            'policy_number' => 'nullable|string|max:100',
            'document_no' => 'nullable|string|max:100',
            'sum_insured_from' => 'nullable|numeric|min:0',
            'sum_insured_to' => 'nullable|numeric|min:0|gte:sum_insured_from',
        ]);

        $query = DB::table('policies as p')
            ->leftJoin('clients as c', 'c.id', '=', 'p.client_id')
            ->leftJoin('departments as d', 'd.id', '=', 'p.department_id')
            ->leftJoin('products as pr', 'pr.id', '=', 'p.product_id')
            ->leftJoin('branches as b', 'b.id', '=', 'p.branch_id')
            ->leftJoin('fiscal_years as fy', 'fy.id', '=', 'p.fiscal_year_id')
            ->leftJoin('tax_invoices as ti', 'ti.policy_id', '=', 'p.id')
            ->whereNotNull('p.product_id')
            ->whereNull('p.deleted_at')
            ->when(!empty($data['department_id']), fn ($q) => $q->where('p.department_id', $data['department_id']))
            ->when(!empty($data['product_id']), fn ($q) => $q->where('p.product_id', $data['product_id']))
            ->when(!empty($data['year']), fn ($q) => $q->where('fy.fiscal_year', $data['year']))
            ->when(!empty($data['underwriting_year']), fn ($q) => $q->where('fy.fiscal_year', $data['underwriting_year']))
            ->when(!empty($data['branch_id']), fn ($q) => $q->where('p.branch_id', $data['branch_id']))
            ->when(!empty($data['date_from']), fn ($q) => $q->where(fn ($dateQuery) => $dateQuery->whereDate('p.issue_date_ad', '>=', $data['date_from'])->orWhere(fn ($emptyDate) => $emptyDate->whereNull('p.issue_date_ad')->whereDate('p.created_at', '>=', $data['date_from']))))
            ->when(!empty($data['date_to']), fn ($q) => $q->where(fn ($dateQuery) => $dateQuery->whereDate('p.issue_date_ad', '<=', $data['date_to'])->orWhere(fn ($emptyDate) => $emptyDate->whereNull('p.issue_date_ad')->whereDate('p.created_at', '<=', $data['date_to']))))
            ->when(!empty($data['document_type']), function ($q) use ($data) {
                if ($data['document_type'] === 'inward') return $q->whereIn('p.document_type', ['inward', '51', '52', '53', '54', '55', '56']);
                return $q->where('p.document_type', $data['document_type']);
            })
            ->when(!empty($data['search']), function ($q) use ($data) {
                $like = '%' . $data['search'] . '%';
                return $q->where(function ($searchQuery) use ($like) {
                    $searchQuery->where('p.policy_number', 'like', $like)
                        ->orWhere('p.document_no', 'like', $like)
                        ->orWhere('c.c_name', 'like', $like)
                        ->orWhere('d.name', 'like', $like)
                        ->orWhere('pr.product_name', 'like', $like);
                });
            })
            ->when(!empty($data['policy_type']), fn ($q) => $q->where(fn ($inner) => $inner->where('p.policy_type', $data['policy_type'])->orWhere('p.endorsement_type', $data['policy_type'])))
            ->when(!empty($data['policy_number']), fn ($q) => $q->where('p.policy_number', 'like', '%' . $data['policy_number'] . '%'))
            ->when(!empty($data['document_no']), fn ($q) => $q->where('p.document_no', 'like', '%' . $data['document_no'] . '%'))
            ->select([
                'p.id', 'p.client_id', 'p.department_id', 'p.product_id', 'p.fiscal_year_id', 'p.parent_policy_id', 'p.policy_number', 'p.document_no', 'p.policy_data', 'p.policy_summary',
                'p.document_type', 'p.policy_type', 'p.endorsement_type', 'p.issue_date_ad', 'p.policy_period_from', 'p.policy_period_to', 'p.status', 'p.tax_invoice_generated_at',
                'ti.invoice_no as vat_bill_no',
                'c.c_name as client_name', 'd.name as department_name', 'pr.product_name', 'b.branch_name_english as branch_name', 'fy.fiscal_year',
            ])
            ->latest('p.id');

        $user = $request->user();
        if ($user && $user->branch_id && !$user->hasRole('super_admin')) {
            $query->where('p.branch_id', $user->branch_id);
        }

        $policies = $query->get()->map(function ($policy) {
            $policyData = json_decode($policy->policy_data ?: '{}', true) ?: [];
            $summary = json_decode($policy->policy_summary ?: '{}', true) ?: [];
            $premiumComponents = ['premium' => 0, 'pa' => 0, 'rsd_md_st' => 0, 'third_party' => 0];
            foreach ($summary['dynamic_rows'] ?? [] as $row) {
                $category = $row['category'] ?? null;
                if (array_key_exists($category, $premiumComponents)) {
                    $premiumComponents[$category] += (float) ($row['premium_amount'] ?? 0);
                }
            }
            $sumInsured = is_numeric($policyData['sum_insured'] ?? null)
                ? (float) $policyData['sum_insured']
                : collect($policyData)->filter(fn ($value, $key) => str_starts_with((string) $key, 'total_sum_insured') && is_numeric($value))->sum();

            return [
                'id' => $policy->id,
                'client_id' => $policy->client_id,
                'department_id' => $policy->department_id,
                'product_id' => $policy->product_id,
                'client_name' => $policy->client_name,
                'policy_number' => $policy->policy_number ?: ($policyData['policy_number'] ?? $policyData['policy_no'] ?? '-'),
                'document_no' => $policy->document_no ?: '-',
                'sum_insured' => round($sumInsured, 2),
                'premium' => round((float) ($summary['premium_total']['amount'] ?? $summary['total']['amount'] ?? 0), 2),
                'premium_components' => array_map(fn ($amount) => round($amount, 2), $premiumComponents),
                'department_name' => $policy->department_name,
                'product_name' => $policy->product_name,
                'branch_name' => $policy->branch_name,
                'fiscal_year' => $policy->fiscal_year,
                'underwriting_year' => $policyData['underwriting_year'] ?? $policy->fiscal_year,
                'nepali_month' => $policyData['nepali_month'] ?? null,
                'risk_type' => $policyData['risk_type'] ?? $policyData['riskType'] ?? null,
                'motor_policy_type' => $policyData['motor_policy_type'] ?? $policyData['motorPolicyType'] ?? null,
                'document_type' => $policy->document_type,
                'policy_type' => $policy->policy_type,
                'endorsement_type' => $policy->endorsement_type,
                'policy_data' => $policyData,
                'issue_date_ad' => $policy->issue_date_ad,
                'fiscal_year_id' => $policy->fiscal_year_id,
                'parent_policy_id' => $policy->parent_policy_id,
                'policy_period_from' => $policy->policy_period_from,
                'policy_period_to' => $policy->policy_period_to,
                'status' => $policy->status,
                'tax_invoice_generated_at' => $policy->tax_invoice_generated_at,
                'vat_bill_no' => $policy->vat_bill_no,
            ];
        })->values();

        $policies = $policies->filter(function ($policy) use ($data) {
            $contains = static fn ($value, $needle) => !$needle || str_contains(strtolower((string) $value), strtolower((string) $needle));
            return $contains($policy['nepali_month'], $data['nepali_month'] ?? null)
                && $contains($policy['risk_type'], $data['risk_type'] ?? null)
                && $contains($policy['motor_policy_type'], $data['motor_policy_type'] ?? null)
                && (empty($data['sum_insured_from']) || $policy['sum_insured'] >= (float) $data['sum_insured_from'])
                && (empty($data['sum_insured_to']) || $policy['sum_insured'] <= (float) $data['sum_insured_to']);
        })->values();

        $calculations = ReinsuranceCalculation::query()
            ->whereIn('policy_id', $policies->pluck('id'))
            ->orderBy('row_order')
            ->get()
            ->groupBy('policy_id');

        $distributions = ReinsuranceDistribution::query()
            ->whereIn('policy_id', $policies->pluck('id'))
            ->orderBy('row_order')
            ->get()
            ->groupBy('policy_id');

        $policies = $policies->map(function ($policy) use ($calculations, $distributions) {
            $policy['calculation_rows'] = $calculations->get($policy['id'], collect())->values();
            $policy['distribution_rows'] = $distributions->get($policy['id'], collect())->values();
            return $policy;
        });

        if (!empty($data['status'])) {
            $policies = $policies->filter(fn ($policy) => $data['status'] === 'distributed'
                ? $policy['calculation_rows']->isNotEmpty() || $policy['distribution_rows']->isNotEmpty()
                : $policy['calculation_rows']->isEmpty() && $policy['distribution_rows']->isEmpty())->values();
        }

        return response()->json($policies);
    }
}
