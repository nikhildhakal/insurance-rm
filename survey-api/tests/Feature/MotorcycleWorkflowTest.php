<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\PolicyController;
use App\Models\Account\AccountHeadMapping;
use App\Services\Accounting\PremiumVoucherBuilder;
use Database\Seeders\MotorcycleScenarioSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Throwable;

/**
 * Customer -> policy -> approval -> schedule data -> endorsements, saved to a real MySQL database.
 * Premiums are calculated by the frontend (survey-frontend/src/lib/motorcycle) and read from computed.json.
 */
class MotorcycleWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    /** MOTORCYCLE_KEEP=1 keeps the created records; otherwise each test's records are rolled back. */
    protected function connectionsToTransact(): array
    {
        return filter_var(getenv('MOTORCYCLE_KEEP'), FILTER_VALIDATE_BOOLEAN) ? [] : [null];
    }

    private MotorcycleScenarioSeeder $motor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->motor = new MotorcycleScenarioSeeder();
        $this->motor->prepare();
    }

    private ?int $policyId = null;

    /** Appends this check to the run's results while the records still exist. */
    protected function tearDown(): void
    {
        if (getenv('MOTORCYCLE_DATA')) {
            $message = explode('Failed asserting', $this->status()->message())[0];
            file_put_contents(MotorcycleScenarioSeeder::directory() . '/results.jsonl', json_encode([
                'suite' => 'workflow',
                'name' => ($this->name() === 'test_endorsement' ? 'endorsement ' : 'policy ')
                    . str_replace('"', '', (string) $this->dataName()),
                'passed' => $this->status()->isSuccess(),
                'findings' => $this->status()->isSuccess() ? [] : array_values(array_filter(array_map('trim', explode("\n", $message)))),
                'policy_id' => $this->policyId,
            ], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND);
        }
        parent::tearDown();
    }

    public static function scenarios(): iterable
    {
        $path = MotorcycleScenarioSeeder::directory() . '/computed.json';
        foreach (array_keys(json_decode(file_get_contents($path), true)) as $name) {
            yield $name => [$name];
        }
    }

    #[DataProvider('scenarios')]
    public function test_customer_to_policy_schedule(string $name): void
    {
        $scenario = $this->motor->scenario($name);
        $found = [];
        $ids = $this->motor->seedScenario($name);
        $this->policyId = $ids['policy_id'];

        $this->assertDatabaseHas('clients', ['id' => $ids['client_id'], 'c_name' => $scenario['customer']['c_name']]);
        $this->assertDatabaseHas('client_kyc_details', ['client_id' => $ids['client_id'], 'name_np' => $scenario['customer']['name_np']]);

        $this->motor->approve($ids['policy_id']);
        $row = DB::table('policies')->find($ids['policy_id']);
        $this->assertNotNull($row->verified_at);
        $this->assertNotEmpty($row->policy_number);

        $template = $this->motor->call_(PolicyController::class, 'templateData', [
            'client_id' => $ids['client_id'], 'document_no' => $row->document_no,
        ]);
        $this->compareFields($found, 'schedule data', $scenario['policy_data'], $template['policy_data']);
        $this->comparePremium($found, 'policy', $scenario, $template);
        foreach (['policy_period_from', 'policy_period_to'] as $column) {
            if (substr((string) $row->{$column}, 0, 10) !== $scenario['policy_data'][$column]) {
                $found[] = "[database] {$column} stored as {$row->{$column}}";
            }
        }
        foreach (['warranty_template', 'general_template', 'risk_and_situation'] as $key) {
            if (empty($template['warranties'][$key])) {
                $found[] = "[schedule data] warranty clause {$key} is empty";
            }
        }
        if (empty($template['client']['kyc_detail']['name_np'])) {
            $found[] = '[schedule data] customer Nepali name is empty';
        }

        $this->assertSame([], $found, implode("\n", $found));
    }

    public static function endorsements(): iterable
    {
        foreach (['government', 'non_government'] as $ownership) {
            foreach (['comprehensive', 'third_party'] as $cover) {
                foreach (['additional_policy', 'refund_policy', 'cancellation_policy', 'ownership_transfer'] as $type) {
                    // Third Party may use short period or pro-rata on endorsements only.
                    foreach ($cover === 'third_party' ? [null, 'short_period', 'pro_rata'] : [null] as $term) {
                        $variant = $term ? "{$type} / {$term}" : $type;
                        yield "{$ownership} / {$cover} / {$variant}" => ["{$ownership} / {$cover} / annual", $type, $term];
                    }
                }
            }
        }
    }

    #[DataProvider('endorsements')]
    public function test_endorsement(string $name, string $type, ?string $term = null): void
    {
        $scenario = $this->motor->scenario($name);
        $snapshot = $scenario['endorsements'][$term ? "{$type} / {$term}" : $type];
        $found = [];
        $ids = $this->motor->seedScenario($name);
        $this->policyId = $ids['policy_id'];
        $this->motor->approve($ids['policy_id']);
        $source = DB::table('policies')->find($ids['policy_id']);
        $isTransfer = $type === 'ownership_transfer';

        $draft = $this->step('create endorsement', fn () => $this->motor->call_(PolicyController::class, 'renewPolicy', [
            'effective_date' => '2026-02-01',
            'expiry_date' => $scenario['policy_data']['policy_period_to'],
            'policy_type' => $type,
        ] + ($isTransfer ? ['endorsement_type' => 'ownership_transfer_endorsement'] : []), $ids['policy_id']));
        $this->policyId = $draft['id'];
        $pending = DB::table('policies')->find($draft['id']);
        $data = json_decode($pending->policy_data, true);
        if (in_array($type, ['additional_policy', 'refund_policy'], true) && (float) ($data['sum_insured'] ?? 0) !== 0.0) {
            $found[] = "[endorsement] draft sum insured should start blank, is {$data['sum_insured']}";
        }
        if ($isTransfer && $pending->client_id !== null) {
            $found[] = '[endorsement] transfer draft still has the old customer';
        }

        $clientId = $isTransfer
            ? $this->motor->customer(['c_name' => 'Hari Lama', 'name_np' => 'हरि लामा', 'c_phone' => '9841000099', 'c_address' => 'Lalitpur-5', 'address_np' => 'ललितपुर-५'])->id
            : $ids['client_id'];

        // A new endorsement stays hidden (pending) until its first save, as in the application.
        $this->step('save endorsement', fn () => $this->motor->savePolicy($snapshot, [
            'policy_id' => $draft['id'],
            'parent_policy_id' => $ids['policy_id'],
            'client_id' => $clientId,
            'policy_type' => $type,
        ] + ($isTransfer ? ['endorsement_type' => 'ownership_transfer_endorsement'] : [])));

        $this->step('approve endorsement', fn () => $this->motor->approve($draft['id']));

        $row = DB::table('policies')->find($draft['id']);
        $this->assertNotNull($row->verified_at);
        if ($row->policy_number !== $source->policy_number) {
            $found[] = "[endorsement] policy number changed from {$source->policy_number} to {$row->policy_number}";
        }
        if (empty($row->endorsement_no)) {
            $found[] = '[endorsement] no endorsement number issued';
        }
        $template = $this->motor->call_(PolicyController::class, 'templateData', [
            'client_id' => $row->client_id, 'document_no' => $row->document_no,
        ]);
        $expected = $snapshot;
        if ($term && ($template['policy_data']['calculation_type'] ?? null) !== $term) {
            $found[] = "[endorsement] period type {$term} was not saved";
        }
        $this->comparePremium($found, $type, $expected, $template);
        $this->compareFields($found, 'endorsement schedule data', $expected['policy_data'], $template['policy_data']);
        $stamp = (float) data_get($template, 'policy_summary.stamp_duty.amount', 0);
        if ($type !== 'cancellation_policy' && $stamp !== 0.0) {
            $found[] = "[endorsement] stamp duty saved as {$stamp}";
        }
        if ($isTransfer && $template['client']['c_name'] !== 'Hari Lama') {
            $found[] = "[endorsement] transfer schedule shows customer {$template['client']['c_name']}";
        }
        if (in_array($type, ['refund_policy', 'cancellation_policy'], true)) {
            // Voucher head mappings the refund voucher is posted to.
            try {
                $this->provideMissingVoucherHeads((int) $source->department_id);
                $this->motor->call_(PolicyController::class, 'generateCreditNote', ['bank_account_id' => $this->refundBankId()], $draft['id']);
                $this->assertDatabaseHas('policy_documents', ['policy_id' => $draft['id'], 'document_type' => 'credit_note']);
            } catch (Throwable $e) {
                $errors = method_exists($e, 'errors') ? implode(' ', array_merge(...array_values($e->errors()))) : $e->getMessage();
                $found[] = "[credit note] not generated: {$errors}";
            }
        }

        $this->assertSame([], $found, implode("\n", $found));
    }

    /**
     * The workflow check is about the policy, not the accounting setup: when the class has no
     * premium voucher head for a part, a temporary "System test" ledger head stands in.
     * Only while records are rolled back; with MOTORCYCLE_KEEP=1 the real mapping is required,
     * because the kept vouchers would point at these heads.
     */
    private function provideMissingVoucherHeads(int $departmentId): void
    {
        if (filter_var(getenv('MOTORCYCLE_KEEP'), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }
        $type = AccountHeadMapping::VOUCHER_PREMIUM;
        $heads = PremiumVoucherBuilder::resolveHeads(AccountHeadMapping::forVoucher($type, $departmentId)->get(), $type, $departmentId);
        $subType = DB::table('account_sub_types')->orderBy('id')->value('id');
        foreach (AccountHeadMapping::COMPONENTS[$type] as $component => $definition) {
            if (isset($heads[$component])) {
                continue;
            }
            $accountId = DB::table('chart_of_accounts')->insertGetId([
                'user_id' => DB::table('users')->orderBy('id')->value('id'),
                'account_sub_type_id' => $subType,
                'code' => 'SYSTEST-' . strtoupper($component),
                'budget_code' => 'N/A',
                'account_name' => "System test – {$definition['label']}",
                'created_at' => now(), 'updated_at' => now(),
            ]);
            AccountHeadMapping::create([
                'voucher_type' => $type, 'component' => $component, 'department_id' => $departmentId,
                'chart_of_account_id' => $accountId, 'side' => $definition['side'],
                'party_role' => $definition['party_role'], 'sort_order' => 0, 'is_active' => true,
            ]);
        }
    }

    private function refundBankId(): int
    {
        return DB::table('bank_accounts')->value('id') ?: DB::table('bank_accounts')->insertGetId([
            'chart_of_account_id' => DB::table('chart_of_accounts')->orderBy('id')->value('id'),
            'nickname' => 'Refund bank', 'account_number' => 'TEST-0001',
            'reconciliation_start_date' => '2026-01-01', 'opening_balance' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function step(string $label, callable $action): array
    {
        try {
            return $action();
        } catch (Throwable $e) {
            $errors = method_exists($e, 'errors') ? json_encode($e->errors()) : $e->getMessage();
            $this->fail("[{$label}] {$errors}");
        }
    }

    /** Every entered value must come back unchanged in the data the schedule is built from. */
    private function compareFields(array &$found, string $label, array $entered, array $saved): void
    {
        foreach (MotorcycleScenarioSeeder::data('config')['product']['policy_form_fields'] as $field) {
            $key = $field['value'] ?? '';
            if (!array_key_exists($key, $entered) || $entered[$key] === '') {
                continue;
            }
            $actual = $saved[$key] ?? null;
            if ($actual === null || $actual === '') {
                $found[] = "[{$label}] {$key} is empty (entered {$entered[$key]})";
            } elseif ($actual != $entered[$key]) {
                $found[] = "[{$label}] {$key}: entered {$entered[$key]}, saved " . json_encode($actual);
            }
        }
    }

    private function comparePremium(array &$found, string $label, array $expected, array $template): void
    {
        foreach (['premium_total', 'vat', 'total'] as $key) {
            $want = (float) data_get($expected, "policy_summary.{$key}.amount", 0);
            // Endorsements are saved without stamp duty.
            if ($key === 'total' && $label !== 'policy' && $label !== 'cancellation_policy') {
                $want -= (float) data_get($expected, 'policy_summary.stamp_duty.amount', 0);
            }
            $got = (float) data_get($template, "policy_summary.{$key}.amount", 0);
            if (abs($want - $got) > 0.05) {
                $found[] = "[{$label}] {$key}: calculated {$want}, saved {$got}";
            }
        }
        if (count($template['risk_premium'] ?? []) !== count($expected['risk_premium'])) {
            $found[] = "[{$label}] premium rows: calculated " . count($expected['risk_premium']) . ', saved ' . count($template['risk_premium'] ?? []);
        }
    }
}
