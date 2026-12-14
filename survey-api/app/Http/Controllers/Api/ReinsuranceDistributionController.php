<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReinsuranceDistribution;
use App\Models\ReinsuranceCompany;
use App\Models\Policy;
use App\Mail\FacultativeOfferMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Spatie\Browsershot\Browsershot;

class ReinsuranceDistributionController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'policy_id' => 'required|exists:policies,id',
            'department_id' => 'required|exists:departments,id',
            'product_id' => 'required|exists:products,id',
            'year' => 'required|string|max:20',
        ]);

        $rows = ReinsuranceDistribution::where($data)->orderBy('row_order')->get();
        $section = null;
        $rows = $rows->map(function ($row) use (&$section) {
            $saved = collect($row->toArray())->except(['id', 'policy_id', 'department_id', 'product_id', 'created_at', 'updated_at'])->all();
            $rowSection = $saved['section'] ?: $section;
            $saved['section'] = $rowSection !== $section ? $rowSection : null;
            $section = $rowSection;
            return $saved;
        })->values();

        return response()->json(['rows' => $rows]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'policy_id' => 'required|exists:policies,id',
            'department_id' => 'required|exists:departments,id',
            'product_id' => 'required|exists:products,id',
            'year' => 'required|string|max:20',
            'total_sum_insured' => 'nullable|numeric',
            'total_premium' => 'nullable|numeric',
            'rows' => 'required|array',
        ]);

        DB::transaction(function () use ($data) {
            $scope = ReinsuranceDistribution::where('policy_id', $data['policy_id'])
                ->where('department_id', $data['department_id'])
                ->where('product_id', $data['product_id'])
                ->where('year', $data['year']);
            $rowOrders = array_keys($data['rows']);
            $scope->whereNotIn('row_order', $rowOrders)->delete();

            $section = null;
            foreach ($data['rows'] as $order => $row) {
                $section = $row['section'] ?? $section;
                ReinsuranceDistribution::updateOrCreate([
                    'policy_id' => $data['policy_id'], 'year' => $data['year'], 'row_order' => $order,
                ], [
                    'department_id' => $data['department_id'], 'product_id' => $data['product_id'], 'section' => $section,
                    'calculation_type' => $row['calculation_type'] ?? null,
                    'is_total' => (bool) ($row['is_total'] ?? false), 'is_remaining' => (bool) ($row['is_remaining'] ?? false),
                    'ri_company' => $row['ri_company'] ?? null, 'broker' => $row['broker'] ?? null,
                    'share_percentage' => $row['share_percentage'] ?? null, 'sum_insured' => $row['sum_insured'] ?? null,
                    'premium' => $row['premium'] ?? null, 'ri_commission_rate' => $row['ri_commission_rate'] ?? null,
                    'ri_commission' => $row['ri_commission'] ?? null, 'tds_on_ri_commission' => $row['tds_on_ri_commission'] ?? null,
                    'net_ri_commission' => $row['net_ri_commission'] ?? null, 'total_sum_insured' => $data['total_sum_insured'] ?? null,
                    'total_premium' => $data['total_premium'] ?? null,
                ]);
            }
        });

        return response()->json(['message' => 'Distribution saved'], 201);
    }

    public function destroy(Request $request)
    {
        $data = $request->validate([
            'policy_id' => 'required|exists:policies,id',
            'department_id' => 'required|exists:departments,id',
            'product_id' => 'required|exists:products,id',
            'year' => 'required|string|max:20',
        ]);

        ReinsuranceDistribution::where($data)->delete();

        return response()->json(['message' => 'Distribution removed']);
    }

    public function sendFacultativeOffer(Request $request)
    {
        $data = $request->validate([
            'policy_id' => 'required|exists:policies,id',
            'company_id' => 'required|exists:reinsurance_companies,id',
            'year' => 'nullable|string|max:20',
            'share_percent' => 'required|numeric|min:0|max:100',
            'sum_insured' => 'required|numeric|min:0',
            'premium' => 'required|numeric|min:0',
            'risk_covered' => 'nullable|string|max:500',
            'period_from' => 'nullable|string|max:50', 'period_to' => 'nullable|string|max:50',
            'total_premium' => 'nullable|numeric|min:0', 'personal_accident' => 'nullable|numeric|min:0',
            'rsd_md_st' => 'nullable|numeric|min:0', 'third_party' => 'nullable|numeric|min:0',
            'our_retention' => 'nullable|numeric|min:0', 'ri_commission_rate' => 'nullable|numeric|min:0|max:100',
            'subject' => 'sometimes|required|string|max:255',
            'message' => 'sometimes|required|string|max:10000',
            'as_pdf' => 'nullable|boolean',
        ]);

        $company = ReinsuranceCompany::with(['district:id,name', 'localLevel:id,name'])->findOrFail($data['company_id']);
        $recipient = $company->email ?: $company->foreign_email;
        abort_unless(filter_var($recipient, FILTER_VALIDATE_EMAIL), 422, 'Selected company does not have a valid email address.');
        $policy = Policy::with(['client', 'product', 'department'])->findOrFail($data['policy_id']);
        $money = static fn ($value) => number_format((float) $value, 2);
        $companyAddress = collect([
            $company->foreign_full_address, $company->foreign_city, $company->foreign_country,
        ])->filter(fn ($value) => filled($value))->implode(', ');
        if ($companyAddress === '') {
            $provinceNames = [1 => 'Koshi', 2 => 'Madhesh', 3 => 'Bagmati', 4 => 'Gandaki', 5 => 'Lumbini', 6 => 'Karnali', 7 => 'Sudurpashchim'];
            $companyAddress = $company->location_name ?: collect([
                ($company->tole || $company->ward_no) ? trim(($company->tole ?: '') . '-' . ($company->ward_no ?: ''), '-') : null, $company->district?->name,
                $provinceNames[(int) $company->province_id] ?? null,
            ])->filter(fn ($value) => filled($value))->implode(', ');
        }
        $companyAddress = $companyAddress ?: '-';
        $policyData = $policy->policy_data ?? [];
        $riskCovered = data_get($policyData, 'risk_covered')
            ?: data_get($policyData, 'type_of_coverage')
            ?: $policy->type_of_coverage
            ?: $policy->type_of_insurance
            ?: ($data['risk_covered'] ?? null)
            ?: '-';
        $sender = $request->user();
        $senderName = $sender?->name ?: '';
        $senderRole = $sender ? str_replace('_', ' ', $sender->getRoleNames()->implode(', ')) : '';
        $body = "Ref No.: " . ($policy->document_no ?: $policy->policy_number ?: '-') . "\n"
            . "To: " . ($company->company_name ?: '-') . "\n{$companyAddress}\n\n"
            . now()->format('l, F j, Y') . "\n\nDear Sir,\n"
            . "We are pleased to offer Period Extension facultative Re-Insurance as below.\n\n"
            . "Insured: " . ($policy->client?->c_name ?: '-') . "\n"
            . "Policy From: " . ($data['period_from'] ?? '-') . "\n"
            . "Policy To: " . ($data['period_to'] ?? '-') . "\n"
            . "Total Premium: NRs. " . $money($data['total_premium'] ?? $data['premium']) . "\n"
            . "Personal Accident: NRs. " . $money($data['personal_accident'] ?? 0) . "\n"
            . "RSD/MD/ST: NRs. " . $money($data['rsd_md_st'] ?? 0) . "\n"
            . "Third Party: NRs. " . $money($data['third_party'] ?? 0) . "\n"
            . "Risk Covered: {$riskCovered}\n"
            . "Sum Insured: NRs. {$money($data['sum_insured'])}\n"
            . "Our Retention: NRs. {$money($data['our_retention'] ?? 0)}\n"
            . "Facultative Offered: NRs. {$money($data['sum_insured'])}\n"
            . "Gross Premium: NRs. {$money($data['premium'])}\n"
            . "Period: " . ($data['period_from'] ?? '-') . ' to ' . ($data['period_to'] ?? '-') . "\n"
            . "Rate: @ " . ($data['ri_commission_rate'] ?? '-') . "%\n"
            . "RI Commission: " . ($data['ri_commission_rate'] ?? '-') . "% including all Service Charges\n\n"
            . "Thanking You\n\n{$senderName}\n"
            . ($senderRole ? "{$senderRole}\n" : '')
            . "Reinsurance Department";

        $offer = [
            'refNo' => $policy->document_no ?: $policy->policy_number ?: '-',
            'companyName' => $company->company_name ?: '-',
            'companyAddress' => $companyAddress,
            'date' => now()->format('l, F j, Y'), 'insured' => $policy->client?->c_name ?: '-',
            'riskCovered' => $riskCovered, 'sumInsured' => $data['sum_insured'],
            'totalPremium' => $data['total_premium'] ?? $data['premium'],
            'personalAccident' => $data['personal_accident'] ?? 0, 'rsdMdSt' => $data['rsd_md_st'] ?? 0,
            'thirdParty' => $data['third_party'] ?? 0,
            'retention' => $data['our_retention'] ?? 0, 'facultativeOffered' => $data['sum_insured'],
            'premium' => $data['premium'], 'periodFrom' => $data['period_from'] ?? '-',
            'periodTo' => $data['period_to'] ?? '-', 'rate' => $data['ri_commission_rate'] ?? '-',
            'senderName' => $senderName, 'senderRole' => $senderRole,
        ];
        $pdf = null;
        if ($request->boolean('as_pdf')) {
            $html = view('emails.facultative-offer', ['offer' => $offer])->render();
            $pdf = Browsershot::html($html)->format('A4')->margins(15, 15, 15, 15)
                ->showBackground()->timeout(60)->waitUntilDOMContentLoaded()->pdf();
        }

        Mail::to($recipient)->send(new FacultativeOfferMail(
            $data['subject'] ?? 'Facultative Reinsurance Offer',
            $data['message'] ?? $body,
            $pdf,
        ));

        return response()->json(['message' => 'Facultative offer sent']);
    }
}
