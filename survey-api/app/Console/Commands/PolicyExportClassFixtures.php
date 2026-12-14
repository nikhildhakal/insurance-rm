<?php

namespace App\Console\Commands;

use App\Models\Department;
use App\Models\DepartmentLookupSetting;
use App\Models\Product;
use Illuminate\Console\Command;

class PolicyExportClassFixtures extends Command
{
    protected $signature = 'policy:export-class-fixtures';

    protected $description = 'Export every class form (read-only) for PolicyRollupAllClassesTest';

    private const KEYS = ['type', 'label', 'value', 'control', 'defaultValue', 'derivedFrom', 'totalFormulas', 'columns',
        'default_rows', 'allowAddRow', 'hidden', 'numeric', 'section_fields'];

    public function handle(): int
    {
        $departments = Department::pluck('name', 'id');
        $classes = Product::orderBy('id')->get()
            ->filter(fn ($product) => !empty($product->policy_form_fields))
            ->map(fn ($product) => [
                'product_id' => $product->id,
                'product' => $product->product_name,
                'department_id' => $product->department_id,
                'department' => $departments[$product->department_id] ?? '',
                'fields' => array_map($this->slim(...), $product->policy_form_fields),
            ])->values();

        $path = base_path('tests/fixtures/policy-class-forms.json');
        file_put_contents($path, json_encode([
            'classes' => $classes,
            'settings' => DepartmentLookupSetting::get(['department_id', 'key', 'value'])->toArray(),
        ], JSON_UNESCAPED_UNICODE));
        $this->info("{$classes->count()} classes written to {$path}");

        return self::SUCCESS;
    }

    private function slim(mixed $field): mixed
    {
        if (!is_array($field)) {
            return $field;
        }
        $result = array_intersect_key($field, array_flip(self::KEYS));
        foreach (['columns', 'section_fields'] as $key) {
            if (!empty($result[$key])) {
                $result[$key] = array_map($this->slim(...), $result[$key]);
            }
        }

        return $result;
    }
}
