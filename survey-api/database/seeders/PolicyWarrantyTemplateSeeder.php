<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PolicyWarrantyTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $departments = DB::table('departments')->get();
        $templates = [];
        $now = now();

        foreach ($departments as $dept) {
            $product = DB::table('products')
                ->where('department_id', $dept->id)
                ->first();

            if (!$product) continue;

            $templateTypes = [
                'general_template' => 'General Template',
                'warranty_template' => 'Warranty Template',
                'risk_and_situation' => 'Risk And Situation'
            ];

            foreach ($templateTypes as $key => $label) {
                $templates[] = [
                    'field_key' => $key,
                    'label' => $label,
                    'text' => "Sample {$label} text for {$dept->name} - {$product->product_name}",
                    'department_id' => $dept->id,
                    'product_id' => $product->id,
                    'created_by' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        $templates = array_filter($templates, fn ($template) => !DB::table('policy_warranty_templates')
            ->where(\Illuminate\Support\Arr::only($template, ['department_id', 'product_id', 'field_key', 'label']))
            ->exists());

        DB::table('policy_warranty_templates')->insert(array_values($templates));

        $this->command->info('Inserted ' . count($templates) . ' templates');
    }
}
