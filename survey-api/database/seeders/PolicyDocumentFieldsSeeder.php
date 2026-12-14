<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PolicyDocumentFieldsSeeder extends Seeder
{
    private const DOCS = [
        'Motor Insurance' => [
            ['registration_book_blue_book', 'Registration Book (Blue Book)', false],
            ['purchase_book', 'Purchase Book', false],
            ['documents_others', 'Others', true],
        ],
        'Property Insurance' => [
            ['lalpurja', 'Lalpurja', false],
            ['stock_details', 'Stock Details', false],
            ['documents_others', 'Others', true],
        ],
    ];

    public function run(): void
    {
        foreach (self::DOCS as $department => $docs) {
            foreach (DB::table('products')->where('department_name', $department)->get(['id', 'policy_form_fields']) as $product) {
                $fields = json_decode($product->policy_form_fields ?? '[]', true) ?: [];
                if (in_array('documents_section', array_column($fields, 'value'), true)) {
                    continue;
                }

                $order = max([0, ...array_map(fn ($f) => (int) ($f['sort_order'] ?? 0), $fields)]);
                $base = [
                    'type' => null, 'hidden' => false, 'columns' => [], 'numeric' => false, 'options' => [],
                    'col_span' => 30, 'disabled' => false, 'label_np' => null, 'readonly' => false,
                    'cellTypes' => [], 'is_custom' => true, 'visibleIf' => null, 'extraField' => null,
                    'allowAddRow' => false, 'cellOptions' => [], 'derivedFrom' => [], 'defaultValue' => null,
                    'default_rows' => [], 'optionsSource' => null, 'lookup_type_id' => null, 'section_fields' => [],
                    'lookup_language' => null, 'showFetchButton' => false, 'lookup_type_label' => null,
                    'multi_view_fields' => null, 'columnWidthEnabled' => false, 'nepaliLabelEnabled' => false,
                    'fetchComparisonField' => null, 'default_rows_formulas' => [], 'property_parent_fields' => null,
                ];

                $fields[] = [...$base, 'label' => 'Documents', 'value' => 'documents_section', 'control' => 'section',
                    'col_span' => 15, 'sort_order' => ++$order, 'section_fields' => array_column($docs, 0)];
                foreach ($docs as [$value, $label, $multiple]) {
                    $fields[] = [...$base, 'label' => $label, 'value' => $value, 'control' => 'document',
                        'multiple' => $multiple, 'sort_order' => ++$order];
                }

                DB::table('products')->where('id', $product->id)
                    ->update(['policy_form_fields' => json_encode($fields, JSON_UNESCAPED_UNICODE)]);
            }
        }
    }
}
