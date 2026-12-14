<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\PolicyRateRule;
use App\Models\PolicyFormulaRule;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BackupPolicySettings extends Command
{
    protected $signature = 'policy:backup-settings';
    protected $description = 'Backs up all product policy settings (form fields, risk premium, formula rules, templates) to storage.';

    public function handle(): int
    {
        $products = Product::with('department')->get();

        $items = $products->map(function ($product) {
            return [
                'department_id' => $product->department_id,
                'product_id' => $product->id,
                'product_name' => $product->product_name,
                'department_name' => $product->department?->name,
                'policy_form_fields' => $product->policy_form_fields ?? [],
                'risk_premium' => PolicyRateRule::where([
                    'department_id' => $product->department_id,
                    'product_id' => $product->id,
                ])->orderBy('sort_order')->get(),
                'formula_rules' => PolicyFormulaRule::where([
                    'department_id' => $product->department_id,
                    'product_id' => $product->id,
                ])->orderBy('sort_order')->get(),
                'templates' => DB::table('policy_warranty_templates')->where([
                    'department_id' => $product->department_id,
                    'product_id' => $product->id,
                ])->get(),
            ];
        })->values();

        $payload = [
            'meta' => ['exported_at' => now()->toIso8601String()],
            'items' => $items,
        ];

        $dateStr = now()->format('Y-m-d');
        $filename = "policy-backups/all-products-policy-backup-{$dateStr}.json";

        Storage::disk('local')->put($filename, json_encode($payload, JSON_PRETTY_PRINT));

        $this->info("Backup saved: {$filename}");

        return self::SUCCESS;
    }
}
