<?php

namespace Database\Seeders;

use App\Http\Controllers\Api\PolicyApprovalController;
use App\Http\Controllers\Api\PolicyController;
use App\Models\Client;
use App\Models\ClientKycDetail;
use App\Models\Department;
use App\Models\PolicyRateRule;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Role;

/**
 * TEST DATA ONLY. One customer and one motorcycle policy per scenario in data/motorcycle.
 * Existing product configuration is reused; the exported config only fills what is missing.
 * Premiums come from computed.json: `UPDATE_COMPUTED=1 npx vitest run src/lib/motorcycle` in survey-frontend.
 *
 * php artisan db:seed --class=MotorcycleScenarioSeeder
 */
class MotorcycleScenarioSeeder extends Seeder
{
    private array $config;

    private array $computed;

    public Department $department;

    public Product $product;

    public int $branchId;

    public User $user;

    /** Set by the System Testing page; otherwise the environment or the saved copy is used. */
    public ?string $runDirectory = null;

    public ?int $userId = null;

    public function run(): void
    {
        $this->prepare();
        foreach (array_keys($this->computed) as $name) {
            $this->seedScenario($name);
            $this->command?->info("Seeded {$name}");
        }
    }

    public static function data(string $file, ?string $directory = null): array
    {
        $path = ($directory ?: self::directory()) . "/{$file}.json";
        if (!is_file($path)) {
            throw new RuntimeException("{$path} is missing.");
        }

        return json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    /** A System Testing run points this at its own copy of the live settings. */
    public static function directory(): string
    {
        return getenv('MOTORCYCLE_DATA') ?: dirname(__DIR__) . '/seeders/data/motorcycle';
    }

    public function scenario(string $name): array
    {
        return $this->computed[$name];
    }

    public function prepare(): void
    {
        if (app()->isProduction() && !$this->userId && !filter_var(getenv('SYSTEM_TESTING_ENABLED'), FILTER_VALIDATE_BOOLEAN)) {
            throw new RuntimeException('Refusing to seed motorcycle test data in production.');
        }
        $this->config = self::data('config', $this->runDirectory);
        $this->computed = self::data('computed', $this->runDirectory);
        $this->importConfig();
        // From the System Testing page the records belong to the super admin who started the run.
        $userId = $this->userId ?: getenv('SYSTEM_TEST_USER_ID');
        if ($userId) {
            $this->user = User::findOrFail($userId);

            return;
        }
        $this->user = User::firstOrCreate(
            ['email' => 'motorcycle.seeder@example.test'],
            ['name' => 'Motorcycle Seeder', 'password' => bcrypt(Str::random(40)), 'role' => 'super_admin'],
        );
        $this->user->assignRole(Role::findOrCreate('super_admin', 'sanctum'));
    }

    /** Saves the customer and policy through the same controller the application uses. */
    public function seedScenario(string $name): array
    {
        $scenario = $this->scenario($name);
        $client = $this->customer($scenario['customer']);
        $saved = $this->savePolicy($scenario, ['client_id' => $client->id, 'policy_type' => 'fresh_policy']);

        return ['client_id' => $client->id, 'policy_id' => $saved['id'], 'document_no' => $saved['document_no']];
    }

    /**
     * Creates one case so it can be opened in the application: "government / comprehensive / annual",
     * or "endorsement government / comprehensive / refund_policy".
     */
    public function createCase(string $name): int
    {
        $key = preg_replace('/^(policy|endorsement) /', '', $name);
        if (!str_starts_with($name, 'endorsement ')) {
            return $this->seedScenario($key)['policy_id'];
        }

        // A fourth part is the endorsement's own period type: ".../ refund_policy / short_period".
        [$ownership, $cover, $variant] = explode(' / ', $key, 3);
        $type = explode(' / ', $variant)[0];
        $scenarioName = "{$ownership} / {$cover} / annual";
        $scenario = $this->scenario($scenarioName);
        $ids = $this->seedScenario($scenarioName);
        $this->approve($ids['policy_id']);
        $transfer = $type === 'ownership_transfer' ? ['endorsement_type' => 'ownership_transfer_endorsement'] : [];
        $draft = $this->call_(PolicyController::class, 'renewPolicy', [
            'effective_date' => '2026-02-01',
            'expiry_date' => $scenario['policy_data']['policy_period_to'],
            'policy_type' => $type,
        ] + $transfer, $ids['policy_id']);
        $clientId = $transfer
            ? $this->customer(['c_name' => 'Hari Lama', 'name_np' => 'हरि लामा', 'c_phone' => '9841000099', 'c_address' => 'Lalitpur-5', 'address_np' => 'ललितपुर-५'])->id
            : $ids['client_id'];
        $this->savePolicy($scenario['endorsements'][$variant], [
            'policy_id' => $draft['id'],
            'parent_policy_id' => $ids['policy_id'],
            'client_id' => $clientId,
            'policy_type' => $type,
        ] + $transfer);
        $this->approve($draft['id']);

        return $draft['id'];
    }

    /** True when the run's calculated data has what is needed to create this case. */
    public static function hasCase(array $computed, string $name): bool
    {
        $key = preg_replace('/^(policy|endorsement) /', '', $name);
        if (!str_starts_with($name, 'endorsement ')) {
            return isset($computed[$key]);
        }
        $parts = explode(' / ', $key, 3);

        return count($parts) === 3 && isset($computed["{$parts[0]} / {$parts[1]} / annual"]['endorsements'][$parts[2]]);
    }

    public function customer(array $data): Client
    {
        $client = Client::firstOrCreate(
            ['c_phone' => $data['c_phone'], 'c_name' => $data['c_name']],
            ['c_address' => $data['c_address'], 'created_by' => $this->user->id],
        );
        ClientKycDetail::firstOrCreate(['client_id' => $client->id], [
            'kyc_no' => 'KYC-MC-' . $client->id,
            'name_en' => $data['c_name'],
            'name_np' => $data['name_np'],
            'mobile_number' => $data['c_phone'],
            'tole_np' => $data['address_np'],
        ]);

        return $client;
    }

    /** @param array $snapshot policy_data, risk_premium and policy_summary from computed.json */
    public function savePolicy(array $snapshot, array $extra): array
    {
        $data = $snapshot['policy_data'];

        return $this->call_(PolicyController::class, 'storePolicy', array_merge([
            'department_id' => $this->department->id,
            'product_id' => $this->product->id,
            'branch_id' => $this->branchId,
            'policy_period_from' => $data['policy_period_from'],
            'policy_period_to' => $data['policy_period_to'],
            'proposal_date' => $data['proposal_date'],
            'issue_date_ad' => $data['issue_date_ad'],
            'policy_data' => array_diff_key($data, array_flip(['policy_type', 'policy_number'])),
            'risk_premium' => $snapshot['risk_premium'],
            'policy_summary' => $snapshot['policy_summary'],
            'warranties' => collect($this->config['warranty_templates'])->pluck('text', 'field_key')->all(),
        ], $extra));
    }

    public function approve(int $policyId): array
    {
        return $this->call_(PolicyApprovalController::class, 'approve', [], $policyId);
    }

    public function call_(string $controller, string $method, array $input, mixed ...$arguments): array
    {
        $request = Request::create('/', 'POST', $input);
        $request->setUserResolver(fn () => $this->user);
        auth()->setUser($this->user);
        app()->instance('request', $request);

        return app($controller)->{$method}($request, ...$arguments)->getData(true);
    }

    private function importConfig(): void
    {
        $config = $this->config;
        $this->department = Department::firstOrCreate(
            ['name' => $config['department']['name']],
            ['code' => $config['department']['code'], 'name_np' => $config['department']['name_np'], 'is_enabled' => true],
        );

        $source = $config['product'];
        $this->product = Product::firstOrCreate(
            ['department_id' => $this->department->id, 'product_name' => $source['product_name']],
            [
                'product_code' => $source['product_code'],
                'department_code' => $source['department_code'],
                'department_name' => $source['department_name'],
                'product_name_np' => $source['product_name_np'],
                'short_form' => $source['short_form'],
                'is_enabled' => true,
            ],
        );
        // Query builder: the JSON columns are written exactly as exported.
        foreach (['policy_form_fields', 'schedule_settings', 'summary_settings'] as $column) {
            DB::table('products')->where('id', $this->product->id)->whereNull($column)
                ->update([$column => json_encode($source[$column], JSON_UNESCAPED_UNICODE)]);
        }
        $this->product->refresh();
        $scope = ['department_id' => $this->department->id, 'product_id' => $this->product->id];

        if (!PolicyRateRule::where($scope)->exists()) {
            foreach ($config['rate_rows'] as $row) {
                DB::table('policy_rate_rules')->insert($row + $scope + ['created_at' => now(), 'updated_at' => now()]);
            }
        }
        foreach ($config['formula_rules'] as $rule) {
            if (!DB::table('policy_formula_rules')->where($scope + ['field_key' => $rule['field_key']])->exists()) {
                $rule['formula_config'] = json_encode($rule['formula_config']);
                DB::table('policy_formula_rules')->insert($rule + $scope + ['created_at' => now(), 'updated_at' => now()]);
            }
        }
        foreach ($config['department_settings'] as $setting) {
            DB::table('department_lookup_settings')->insertOrIgnore($setting + [
                'department_id' => $this->department->id, 'label' => $setting['key'], 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        foreach ($config['warranty_templates'] as $template) {
            if (!DB::table('policy_warranty_templates')->where($scope + ['field_key' => $template['field_key'], 'label' => $template['label']])->exists()) {
                DB::table('policy_warranty_templates')->insert(array_merge($template, $scope, ['created_at' => now(), 'updated_at' => now()]));
            }
        }

        if (!DB::table('fiscal_years')->where('is_default', true)->exists()) {
            DB::table('fiscal_years')->insert(['fiscal_year' => '2082-083', 'is_default' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        foreach ($config['vat'] as $vat) {
            if (!DB::table('classwise_vat_settings')->where($scope + ['fiscal_year' => $vat['fiscal_year']])->exists()) {
                DB::table('classwise_vat_settings')->insert($vat + $scope + ['created_at' => now(), 'updated_at' => now()]);
            }
        }

        $this->branchId = DB::table('branches')->where('disabled', false)->whereNull('deleted_at')->value('id')
            ?: DB::table('branches')->insertGetId(['branch_name_english' => 'Head Office', 'branch_name_nepali' => 'प्रधान कार्यालय', 'branch_code' => 'HO', 'disabled' => false, 'created_at' => now(), 'updated_at' => now()]);
    }
}
