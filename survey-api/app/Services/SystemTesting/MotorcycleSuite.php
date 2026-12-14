<?php

namespace App\Services\SystemTesting;

use App\Models\Department;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** The motorcycle tests: which classes they cover and the live settings they run against. */
class MotorcycleSuite
{
    public static function supports(Product $product): bool
    {
        return (bool) preg_match('/^motor\s*cycle insurance/i', trim($product->product_name));
    }

    /** Writes the class's current settings and the scenarios into the run folder. Read only. */
    public function export(Product $product, string $directory): void
    {
        $department = Department::findOrFail($product->department_id);
        $scope = ['department_id' => $department->id, 'product_id' => $product->id];
        $rows = fn ($query) => $query->get()->map(fn ($row) => array_diff_key((array) $row, array_flip([
            'id', 'department_id', 'product_id', 'created_at', 'updated_at', 'deleted_at', 'created_by', 'updated_by', 'sync_key',
        ])));
        $config = [
            'department' => $rows(DB::table('departments')->where('id', $department->id))->first(),
            'product' => $rows(DB::table('products')->where('id', $product->id))->first(),
            'rate_rows' => $rows(DB::table('policy_rate_rules')->where($scope)->orderBy('sort_order')->orderByRaw("row_type='group' desc")->orderBy('id')),
            'formula_rules' => $rows(DB::table('policy_formula_rules')->where($scope)->orderBy('sort_order'))
                ->map(fn ($rule) => ['formula_config' => json_decode($rule['formula_config'], true)] + $rule),
            'department_settings' => DB::table('department_lookup_settings')->where('department_id', $department->id)->get(['key', 'value']),
            'warranty_templates' => $rows(DB::table('policy_warranty_templates')->where($scope)),
            'vat' => $rows(DB::table('classwise_vat_settings')->where($scope)),
        ];
        foreach (['policy_form_fields', 'schedule_settings', 'summary_settings'] as $column) {
            $config['product'][$column] = json_decode($config['product'][$column] ?? 'null', true);
        }
        $missing = array_keys(array_filter([
            'form fields' => !$config['product']['policy_form_fields'],
            'summary settings' => !$config['product']['summary_settings'],
            'premium rate rows' => $config['rate_rows']->isEmpty(),
            'formulas' => $config['formula_rules']->isEmpty(),
            'VAT setup' => $config['vat']->isEmpty(),
        ]));
        if ($missing) {
            throw new RuntimeException('This class is not fully configured. Missing: ' . implode(', ', $missing) . '.');
        }

        file_put_contents("{$directory}/config.json", json_encode($config, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        copy(database_path('seeders/data/motorcycle/scenarios.json'), "{$directory}/scenarios.json");
    }
}
