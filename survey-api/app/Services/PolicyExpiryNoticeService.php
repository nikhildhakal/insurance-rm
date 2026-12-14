<?php

namespace App\Services;

use App\Models\Account\AccountHeadMapping;
use App\Models\Policy;
use App\Support\NepaliDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Browsershot\Browsershot;

/** Builds the renewal notice document (English / Nepali) for one policy and renders it as HTML or PDF. */
class PolicyExpiryNoticeService
{
    public function __construct(private PolicyExpiryService $expiry, private Rollup\PolicyRollupService $rollup)
    {
    }

    /** All values the notice needs; amounts are numbers, formatting happens in the view. */
    public function data(array $detail, ?int $renewalPolicyId = null): array
    {
        $base = DB::table('policies')->find($detail['id']);
        $form = json_decode($base->policy_data ?: '{}', true) ?: [];
        $chain = $this->rollup->chain($base);
        $renewal = $renewalPolicyId
            ? DB::table('policies')->where('id', $renewalPolicyId)->where('parent_policy_id', $base->id)
                ->where('policy_type', Policy::POLICY_TYPE_RENEWAL)->whereNull('deleted_at')->first()
            : null;
        abort_if($renewalPolicyId && !$renewal, 404, 'Renewal policy not found.');
        $renewalForm = $renewal ? json_decode($renewal->policy_data ?: '{}', true) ?: [] : [];
        $site = DB::table('site_settings')->whereIn('key', [
            'company_name', 'company_name_nepali', 'company_address', 'company_address_nepali',
            'company_phone', 'company_fax', 'company_email', 'site_logo',
        ])->get()->keyBy('key');
        $setting = fn (string $key) => $site[$key]->value_text ?? null;
        $client = DB::table('clients')->find($detail['client_id']);
        $department = DB::table('departments')->where('id', $base->department_id)->value('name') ?? '';

        $agentId = $form['agency'] ?? null;
        $agentName = $form['agency_name'] ?? (is_numeric($agentId) ? DB::table('users')->where('id', $agentId)->value('name') : null);
        $renewalSumInsured = $renewal
            ? $this->policyDataSumInsured($renewalForm)
            : array_sum(array_map(fn ($item) => (float) ($item['amount'] ?? 0), $detail['renewal_sum_insured'] ?? []));

        return [
            'company' => [
                'name' => $setting('company_name'), 'name_np' => $setting('company_name_nepali') ?: $setting('company_name'),
                'address' => $setting('company_address'), 'address_np' => $setting('company_address_nepali') ?: $setting('company_address'),
                'phone' => $setting('company_phone'), 'fax' => $setting('company_fax'), 'email' => $setting('company_email'),
                'logo' => $this->logo($site['site_logo']->value_photo ?? null),
            ],
            'bank' => ['name' => $form['bank_finance'] ?? null, 'name_np' => $form['bank_finance_np'] ?? null,
                'branch' => $form['bank_finance_branch_name'] ?? null,
                'address' => $form['bank_finance_address'] ?? null, 'address_np' => $form['bank_finance_address_np'] ?? null],
            'insured' => ['name' => $detail['insured_name'], 'name_np' => $form['name_np'] ?? $form['name_nepali'] ?? $detail['insured_name'],
                'address' => $client->c_address ?? null, 'address_np' => $form['permanent_address_np'] ?? ($client->c_address ?? null),
                'phone' => $detail['insured_contact']],
            'issue_date' => Carbon::today()->toDateString(),
            'agent' => trim(($form['agency_code'] ?? '') . '/' . ($agentName ?: 'Direct'), '/') ?: 'Direct',
            'policy_number' => $detail['policy_number'],
            'class' => $detail['class'],
            'is_motor' => stripos($department, 'motor') !== false,
            'is_agriculture' => stripos($department, 'agricult') !== false,
            'vehicle_no' => $detail['vehicle_no'],
            'sum_insured' => round($renewalSumInsured, 2),
            'expiry_date' => $detail['expiry_date'],
            'premium' => $this->premium($renewal ? ['base' => $renewal, 'changes' => []] : $chain, $department),
        ];
    }

    private function policyDataSumInsured(array $data): float
    {
        foreach (['sum_insured', 'total_sum_insured'] as $key) {
            $rawValue = $data[$key] ?? null;
            if (!is_scalar($rawValue)) {
                continue;
            }
            $value = str_replace(',', '', (string) $rawValue);
            if ($value !== '' && is_numeric($value)) {
                return (float) $value;
            }
        }

        $values = array_filter($data, fn ($value, $key) => is_scalar($value)
            && str_starts_with((string) $key, 'total_sum_insured')
            && is_numeric(str_replace(',', '', (string) $value)), ARRAY_FILTER_USE_BOTH);

        return array_sum(array_map(fn ($value) => (float) str_replace(',', '', (string) $value), $values));
    }

    /** Premium rows are summed over the base document and its endorsements; refunds subtract. */
    private function premium(array $chain, string $department): array
    {
        $lines = [];
        $pool = $subsidy = $total = $vat = $stamp = 0.0;
        $rate = 0.0;
        foreach (array_merge([$chain['base']], $chain['changes']) as $policy) {
            $summary = json_decode($policy->policy_summary ?? 'null', true) ?: [];
            $sign = $policy->policy_type === \App\Models\Policy::POLICY_TYPE_REFUND ? -1 : 1;
            foreach ($summary['dynamic_rows'] ?? [] as $row) {
                $amount = $sign * abs((float) ($row['premium_amount'] ?? 0));
                $label = trim((string) ($row['description'] ?? ''));
                if (($row['category'] ?? null) === AccountHeadMapping::COMPONENT_RSD_MD_ST) {
                    $pool += $amount;
                } elseif (preg_match('/subsid|अनुदान/iu', $label)) {
                    $subsidy += $amount;
                } else {
                    $lines[$label] = ($lines[$label] ?? 0) + $amount;
                }
            }
            $total += $sign * abs((float) ($summary['premium_total']['amount'] ?? 0));
            $vat += $sign * abs((float) ($summary['vat']['amount'] ?? 0));
            $stamp += $sign * abs((float) ($summary['stamp_duty']['amount'] ?? 0));
            $rate = (float) ($summary['vat']['rate'] ?? $rate);
        }
        if (!$lines) {
            $lines = ['' => $total - $pool]; // '' = plain "Premium Amount"
        }

        return [
            'lines' => $lines, 'pool' => round($pool, 2), 'subsidy' => round($subsidy, 2),
            'subsidy_percent' => $total > 0 ? round(abs($subsidy) / $total * 100, 2) : 0,
            'total' => round($total, 2), 'vat_rate' => $rate, 'vat' => round($vat, 2), 'stamp' => round($stamp, 2),
            'grand_total' => round($total + $vat + $stamp, 2),
        ];
    }

    private function logo(?string $path): ?string
    {
        if (!$path || !Storage::disk('public')->exists($path)) {
            return null;
        }
        $mime = Storage::disk('public')->mimeType($path) ?: 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode(Storage::disk('public')->get($path));
    }

    public function html(array $detail, string $language, ?int $renewalPolicyId = null): string
    {
        $np = $language === 'ne';

        return view('policy-expiry.notice', ['n' => $this->data($detail, $renewalPolicyId), 'np' => $np])->render();
    }

    public function pdf(array $detail, string $language, ?int $renewalPolicyId = null): string
    {
        $shot = Browsershot::html($this->html($detail, $language, $renewalPolicyId));
        if ($node = config('browsershot.node_binary')) $shot->setNodeBinary($node);
        if ($npm = config('browsershot.npm_binary')) $shot->setNpmBinary($npm);
        if ($chrome = config('browsershot.chrome_path')) $shot->setChromePath($chrome);
        if (config('browsershot.no_sandbox')) $shot->noSandbox();

        return $shot->format('A4')->margins(0, 0, 0, 0)->showBackground()->timeout(60)->waitUntilDOMContentLoaded()->pdf();
    }
}
