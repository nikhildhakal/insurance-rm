<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $normalizeNumberedRows = static function (Collection $rows): array {
            $nextSort = 1;

            return $rows->values()->sortBy([
                ['sort_order', 'asc'],
                ['id', 'asc'],
            ])->values()->map(function ($row) use (&$nextSort) {
                $array = (array) $row;
                $array['sort_order'] = ($array['row_type'] ?? 'field') === 'group' ? $nextSort : $nextSort++;

                return $array;
            })->all();
        };
        $normalizeSequentialRows = static function (Collection $rows): array {
            return $rows->values()->sortBy([
                ['sort_order', 'asc'],
                ['id', 'asc'],
            ])->values()->map(function ($row, $index) {
                $array = (array) $row;
                $array['sort_order'] = $index + 1;

                return $array;
            })->all();
        };

        DB::table('policy_rate_rules')
            ->select('department_id', 'product_id')
            ->distinct()
            ->orderBy('department_id')
            ->orderBy('product_id')
            ->get()
            ->each(function ($scope) {
                $rows = DB::table('policy_rate_rules')
                    ->where('department_id', $scope->department_id)
                    ->where('product_id', $scope->product_id)
                    ->orderBy('sort_order')
                    ->orderByRaw("CASE WHEN row_type = 'group' THEN 0 ELSE 1 END")
                    ->orderBy('id')
                    ->get();

                $nextSort = 1;
                foreach ($rows->values() as $row) {
                    $sortOrder = ($row->row_type ?? 'field') === 'group' ? $nextSort : $nextSort++;

                    DB::table('policy_rate_rules')
                        ->where('id', $row->id)
                        ->update(['sort_order' => $sortOrder]);
                }
            });

        DB::table('policy_formula_rules')
            ->select('department_id', 'product_id')
            ->distinct()
            ->orderBy('department_id')
            ->orderBy('product_id')
            ->get()
            ->each(function ($scope) {
                $rows = DB::table('policy_formula_rules')
                    ->where('department_id', $scope->department_id)
                    ->where('product_id', $scope->product_id)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();

                foreach ($rows->values() as $index => $row) {
                    DB::table('policy_formula_rules')
                        ->where('id', $row->id)
                        ->update(['sort_order' => $index + 1]);
                }
            });

        DB::table('policy_product_formula_settings')
            ->orderBy('product_id')
            ->orderBy('version')
            ->get()
            ->each(function ($setting) use ($normalizeNumberedRows, $normalizeSequentialRows) {
                $settings = json_decode($setting->settings_json, true) ?: [];

                $settings['rate_rows'] = $normalizeNumberedRows(collect($settings['rate_rows'] ?? []));
                $settings['formula_rules'] = $normalizeSequentialRows(collect($settings['formula_rules'] ?? []));

                DB::table('policy_product_formula_settings')
                    ->where('id', $setting->id)
                    ->update([
                        'settings_json' => json_encode($settings),
                        'updated_at' => now(),
                    ]);
            });

        DB::table('policies')
            ->orderBy('id')
            ->get()
            ->each(function ($policy) use ($normalizeNumberedRows) {
                $riskPremium = json_decode($policy->risk_premium, true) ?: [];
                $calculationResult = json_decode($policy->calculation_result, true) ?: [];

                if ($riskPremium) {
                    $riskPremium = $normalizeNumberedRows(collect($riskPremium));
                }
                if ($calculationResult) {
                    $calculationResult = $normalizeNumberedRows(collect($calculationResult));
                }

                DB::table('policies')
                    ->where('id', $policy->id)
                    ->update([
                        'risk_premium' => json_encode($riskPremium),
                        'calculation_result' => json_encode($calculationResult ?: $riskPremium),
                        'updated_at' => now(),
                    ]);
            });
    }

    public function down(): void
    {
        // Data normalization is intentionally one-way.
    }
};
