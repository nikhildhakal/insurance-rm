<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MotorInsuranceApiSeeder extends Seeder
{
    private string $serverUrl = 'https://survey.volcussoft.com';
    private int $departmentId = 4;
    private int $productId = 17;
    private ?string $apiToken = null;
    private ?string $apiEmail = null;
    private ?string $apiPassword = null;

    // Array to track table insertions
    private array $tableStats = [];

    public function run(): void
    {
        $this->command->info('🚀 Fetching Motor Insurance data from server...');

        // Initialize table statistics
        $this->tableStats = [];

        $this->apiToken = env('SERVER_API_TOKEN')
            ?? env('MOTOR_INSURANCE_API_TOKEN')
            ?? env('SANCTUM_TOKEN');

        $this->apiEmail = env('SERVER_API_EMAIL') ?? 'superadmin@gmail.com';
        $this->apiPassword = env('SERVER_API_PASSWORD') ?? 'pass@123';

        if (!$this->apiToken) {
            $this->command->info('🔐 No API token found, attempting login...');
            $this->apiToken = $this->loginAndGetToken();

            if (!$this->apiToken) {
                $this->command->error('❌ Failed to authenticate with server!');
                $this->command->error('   Check your credentials or add SERVER_API_TOKEN to .env');
                return;
            }
            $this->command->info('✅ Login successful!');
        }

        try {
            $this->fetchAndSeedRiskPremium();
            $this->fetchAndSeedFormulaRules();
            $this->fetchAndSeedProductFormFields();
            $this->fetchAndSeedDepartmentFormFields();
            $this->fetchAndSeedProductScheduleSettings();
            $this->fetchAndSeedTemplates();

            // Print summary of all insertions
            $this->printSummary();

            $this->command->info('✅ Motor Insurance data seeded successfully from server API!');
        } catch (\Exception $e) {
            $this->command->error('❌ Error seeding data: ' . $e->getMessage());
            Log::error('MotorInsuranceApiSeeder error: ' . $e->getMessage());
        }
    }

    private function fetchAndSeedRiskPremium(): void
    {
        $this->command->info('Fetching risk-premium data...');

        $response = $this->fetchFromServer('/api/policy/risk-premium', [
            'department_id' => $this->departmentId,
            'product_id' => $this->productId,
        ]);

        if (!$response || !isset($response['data'])) {
            $this->command->warn('No risk-premium data found, skipping...');
            return;
        }

        $tableName = 'policy_rate_rules';

        // Existing records are never replaced.
        if (DB::table($tableName)->where([
            'department_id' => $this->departmentId,
            'product_id' => $this->productId,
        ])->exists()) {
            $this->command->line("   `{$tableName}` already has records, skipping.");
            return;
        }
        $deletedCount = 0;

        $insertedCount = 0;
        foreach ($response['data'] as $row) {
            DB::table($tableName)->insert([
                'department_id' => $this->departmentId,
                'product_id' => $this->productId,
                'field_key' => $row['field_key'] ?? null,
                'field_id' => $row['field_id'] ?? null,
                'risk_description' => $row['risk_description'] ?? null,
                'row_type' => $row['row_type'] ?? 'field',
                'group_key' => $row['group_key'] ?? null,
                'group_label' => $row['group_label'] ?? null,
                'linked_field' => $row['linked_field'] ?? null,
                'linked_sort_order' => $row['linked_sort_order'] ?? null,
                'rate' => $row['rate'] ?? null,
                'suffix' => $row['suffix'] ?? null,
                'rate_formula_type' => $row['rate_formula_type'] ?? 'none',
                'selected_formula_key' => $row['selected_formula_key'] ?? null,
                'custom_formula_expression' => $row['custom_formula_expression'] ?? null,
                'default_value' => $row['default_value'] ?? null,
                'sort_order' => $row['sort_order'] ?? 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $insertedCount++;
        }

        // Track statistics
        $this->tableStats[$tableName] = [
            'inserted' => $insertedCount,
            'deleted' => $deletedCount
        ];

        $this->command->info("✅ `{$tableName}`: {$insertedCount} rows inserted");
    }

    private function fetchAndSeedFormulaRules(): void
    {
        $this->command->info('Fetching formula-rules data...');

        $response = $this->fetchFromServer('/api/policy/formula-rules', [
            'department_id' => $this->departmentId,
            'product_id' => $this->productId,
        ]);

        if (!$response) {
            $this->command->warn('No formula-rules data found, skipping...');
            return;
        }

        $tableName = 'policy_formula_rules';

        // Existing records are never replaced.
        if (DB::table($tableName)->where([
            'department_id' => $this->departmentId,
            'product_id' => $this->productId,
        ])->exists()) {
            $this->command->line("   `{$tableName}` already has records, skipping.");
            return;
        }
        $deletedCount = 0;

        $insertedCount = 0;
        foreach ($response as $rule) {
            DB::table($tableName)->insert([
                'department_id' => $this->departmentId,
                'product_id' => $this->productId,
                'field_key' => $rule['field_key'] ?? null,
                'particular' => $rule['particular'] ?? null,
                'input_key' => $rule['input_key'] ?? null,
                'section' => $rule['section'] ?? 'comprehensive',
                'rule_type' => $rule['rule_type'] ?? 'tier',
                'formula_config' => is_string($rule['formula_config'] ?? null)
                    ? $rule['formula_config']
                    : json_encode($rule['formula_config'] ?? []),
                'sort_order' => $rule['sort_order'] ?? 0,
                'is_active' => $rule['is_active'] ?? true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $insertedCount++;
        }

        // Track statistics
        $this->tableStats[$tableName] = [
            'inserted' => $insertedCount,
            'deleted' => $deletedCount
        ];

        $this->command->info("✅ `{$tableName}`: {$insertedCount} rows inserted");
    }

    private function fetchAndSeedProductFormFields(): void
    {
        $this->command->info('Fetching product-form-fields data...');

        $response = $this->fetchFromServer('/api/policy/product-form-fields', [
            'product_id' => $this->productId,
        ]);

        if (!$response) {
            $this->command->warn('No product-form-fields data found, skipping...');
            return;
        }

        $tableName = 'products';

        $updatedCount = DB::table($tableName)
            ->where('id', $this->productId)
            ->update([
                'policy_form_fields' => is_string($response) ? $response : json_encode($response),
                'updated_at' => now(),
            ]);

        // Track statistics
        $this->tableStats[$tableName] = [
            'updated' => $updatedCount,
            'product_id' => $this->productId
        ];

        $this->command->info("✅ `{$tableName}`: product ID {$this->productId} updated (policy_form_fields)");
    }

    private function fetchAndSeedDepartmentFormFields(): void
    {
        // $this->command->info('Fetching department-form-field-defaults data...');

        // $response = $this->fetchFromServer('/api/policy/department-form-field-defaults', [
        //     'department_id' => $this->departmentId,
        // ]);

        // if (!$response) {
        //     $this->command->warn('No department-form-field-defaults data found, skipping...');
        //     return;
        // }

        //the api was removed as it is not used anymore.. you can use the excel export controller functoin as reference to make new api

        $tableName = 'departments';

        $updatedCount = DB::table($tableName)
            ->where('id', $this->departmentId)
            ->update([
                'default_policy_form_fields' => is_string($response) ? $response : json_encode($response),
                'updated_at' => now(),
            ]);

        // Track statistics
        $this->tableStats[$tableName] = [
            'updated' => $updatedCount,
            'department_id' => $this->departmentId
        ];

        $this->command->info("✅ `{$tableName}`: department ID {$this->departmentId} updated (default_policy_form_fields)");
    }

    private function fetchAndSeedProductScheduleSettings(): void
    {
        $this->command->info('Fetching product-schedule-settings data...');

        $response = $this->fetchFromServer('/api/policy/product-schedule-settings', [
            'product_id' => $this->productId,
        ]);

        if (!$response) {
            $this->command->warn('No product-schedule-settings data found, skipping...');
            return;
        }

        $tableName = 'products';

        $updatedCount = DB::table($tableName)
            ->where('id', $this->productId)
            ->update([
                'schedule_settings' => is_string($response) ? $response : json_encode($response),
                'updated_at' => now(),
            ]);

        // Track statistics
        if (isset($this->tableStats[$tableName])) {
            $this->tableStats[$tableName]['schedule_settings_updated'] = $updatedCount;
        } else {
            $this->tableStats[$tableName] = [
                'schedule_settings_updated' => $updatedCount,
                'product_id' => $this->productId
            ];
        }

        $this->command->info("✅ `{$tableName}`: product ID {$this->productId} updated (schedule_settings)");
    }

    private function fetchAndSeedTemplates(): void
    {
        $this->command->info('Fetching templates data...');

        $response = $this->fetchFromServer('/api/policy/templates', [
            'department_id' => $this->departmentId,
            'product_id' => $this->productId,
        ]);

        if (!$response) {
            $this->command->warn('No templates data found, skipping...');
            return;
        }

        $tableName = 'policy_warranty_templates';

        // Existing records are never replaced.
        if (DB::table($tableName)->where([
            'department_id' => $this->departmentId,
            'product_id' => $this->productId,
        ])->exists()) {
            $this->command->line("   `{$tableName}` already has records, skipping.");
            return;
        }
        $deletedCount = 0;

        $insertedCount = 0;
        foreach ($response as $template) {
            DB::table($tableName)->insert([
                'field_key' => $template['field_key'] ?? null,
                'label' => $template['label'] ?? null,
                'text' => $template['text'] ?? null,
                'department_id' => $this->departmentId,
                'product_id' => $this->productId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $insertedCount++;
        }

        // Track statistics
        $this->tableStats[$tableName] = [
            'inserted' => $insertedCount,
            'deleted' => $deletedCount
        ];

        $this->command->info("✅ `{$tableName}`: {$insertedCount} rows inserted");
    }

    private function loginAndGetToken(): ?string
    {
        try {
            $this->command->info("Logging in as: {$this->apiEmail}");

            $response = Http::timeout(30)->post($this->serverUrl . '/api/login', [
                'email' => $this->apiEmail,
                'password' => $this->apiPassword,
            ]);

            if (!$response->successful()) {
                $this->command->error("Login failed: HTTP {$response->status()}");
                return null;
            }

            $data = $response->json();

            $this->command->warn('DEBUG - Raw login response: ' . json_encode($data));

            $token = $data['token']
                ?? $data['access_token']
                ?? $data['api_token']
                ?? $data['data']['token']
                ?? $data['data']['access_token']
                ?? null;

            if (!$token) {
                $this->command->error('Login successful but no token in response');
                return null;
            }

            return $token;
        } catch (\Exception $e) {
            $this->command->error("Exception during login: {$e->getMessage()}");
            return null;
        }
    }

    private function fetchFromServer(string $endpoint, array $params = [])
    {
        try {
            $url = $this->serverUrl . $endpoint;

            if (!empty($params)) {
                $url .= '?' . http_build_query($params);
            }

            $this->command->info("Fetching from: $url");

            $http = Http::timeout(30);

            if ($this->apiToken) {
                $http = $http->withToken($this->apiToken);
            }

            $response = $http->get($url);

            if (!$response->successful()) {
                $this->command->warn("Failed to fetch: HTTP {$response->status()}");
                if ($response->status() === 401) {
                    $this->command->error('Authentication failed. Please check your SERVER_API_TOKEN in .env');
                }
                return null;
            }

            return $response->json();
        } catch (\Exception $e) {
            $this->command->warn("Exception fetching data: {$e->getMessage()}");
            return null;
        }
    }

    /**
     * Print a summary of all table operations
     */
    private function printSummary(): void
    {
        $this->command->newLine();
        $this->command->info('📊 ========== SEEDING SUMMARY ==========');
        $this->command->info('   ' . str_repeat('─', 60));

        $totalInserted = 0;
        $totalDeleted = 0;
        $totalUpdated = 0;

        foreach ($this->tableStats as $tableName => $stats) {
            $output = "   📁 `{$tableName}`";

            if (isset($stats['inserted'])) {
                $output .= " | Inserted: {$stats['inserted']}";
                $totalInserted += $stats['inserted'];
            }

            if (isset($stats['deleted'])) {
                $output .= " | Deleted: {$stats['deleted']}";
                $totalDeleted += $stats['deleted'];
            }

            if (isset($stats['updated'])) {
                $output .= " | Updated: {$stats['updated']}";
                $totalUpdated += $stats['updated'];
            }

            if (isset($stats['schedule_settings_updated'])) {
                $output .= " | Schedule Settings Updated: {$stats['schedule_settings_updated']}";
                $totalUpdated += $stats['schedule_settings_updated'];
            }

            if (isset($stats['product_id'])) {
                $output .= " (Product ID: {$stats['product_id']})";
            }

            if (isset($stats['department_id'])) {
                $output .= " (Department ID: {$stats['department_id']})";
            }

            $this->command->line($output);
        }

        $this->command->info('   ' . str_repeat('─', 60));
        $this->command->info("   📈 TOTAL SUMMARY:");
        $this->command->info("      • Total Inserted: {$totalInserted}");
        $this->command->info("      • Total Deleted: {$totalDeleted}");
        $this->command->info("      • Total Updated: {$totalUpdated}");
        $this->command->info('   ' . str_repeat('─', 60));
        $this->command->newLine();
    }
}
