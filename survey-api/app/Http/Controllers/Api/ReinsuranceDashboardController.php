<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReinsuranceCalculation;
use App\Models\ReinsuranceCompany;
use App\Models\ReinsuranceSetting;
use App\Models\ReinsuranceShareDistribution;
use Illuminate\Http\Request;

class ReinsuranceDashboardController extends Controller
{
    public function index(Request $request)
    {
        $settings = ReinsuranceSetting::with(['department:id,name', 'product:id,product_name'])->get();
        $calculations = ReinsuranceCalculation::query()->get([
            'department_id', 'product_id', 'year', 'section', 'is_total', 'ri_company', 'sum_insured', 'total_sum_insured',
        ]);
        $calculationScopes = $calculations->groupBy(fn ($row) => implode(':', [$row->department_id, $row->product_id, $row->year]));
        $alerts = [];

        foreach ($calculationScopes as $scopeRows) {
            $sample = $scopeRows->first();
            $setting = $settings->first(fn ($row) =>
                (string) $row->department_id === (string) $sample->department_id &&
                (string) $row->product_id === (string) $sample->product_id &&
                ((string) $row->year === (string) $sample->year || !$row->year)
            );
            if (!$setting) continue;

            $scope = [
                'department' => $setting->department?->name ?: 'Department',
                'product' => $setting->product?->product_name ?: 'Product',
                'year' => $sample->year ?: 'All years',
            ];
            $check = function (string $label, $value, $limit) use (&$alerts, $scope) {
                $value = (float) $value;
                $limit = (float) $limit;
                if ($limit > 0 && $value > $limit) {
                    $alerts[] = [...$scope, 'label' => $label, 'value' => $value, 'limit' => $limit];
                }
            };
            $rows = fn ($section) => $scopeRows->where('section', $section)->where('is_total', false);
            $check('Direct cession', $rows('Direct Session')->sum(fn ($row) => (float) $row->sum_insured), $setting->direct_cession_maximum_si_limit);
            $check('Retention', $rows('Retention')->sum(fn ($row) => (float) $row->sum_insured), $setting->retention_maximum_si_limit);
            $check('Quota share', $rows('Quota Share')->where('ri_company', 'Reinsurer')->sum(fn ($row) => (float) $row->sum_insured), $setting->quota_share_maximum_si_limit);
            $check('Surplus', $rows('Surplus')->where('ri_company', '!=', 'Surplus Limit')->sum(fn ($row) => (float) $row->sum_insured), $setting->surplus);
            $check('Total treaty', (float) ($scopeRows->firstWhere('total_sum_insured', '!=', null)?->total_sum_insured ?? 0), $setting->total_treaty_limit);
        }

        return response()->json([
            'kpis' => [
                'companies' => ReinsuranceCompany::count(),
                'treaty_setups' => ReinsuranceSetting::count(),
                'share_distributions' => ReinsuranceShareDistribution::count(),
                'calculation_scopes' => $calculationScopes->count(),
            ],
            'alerts' => $alerts,
            'recent_distributions' => ReinsuranceShareDistribution::with([
                'company:id,company_name', 'department:id,name', 'product:id,product_name',
            ])->latest()->limit(8)->get(),
            'recent_setups' => ReinsuranceSetting::with([
                'department:id,name', 'product:id,product_name',
            ])->latest()->limit(6)->get(),
        ]);
    }
}
