<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\PolicyController;
use App\Http\Controllers\Api\PolicyExpiryController;
use App\Http\Controllers\Api\PolicyRollupSettingController;
use App\Models\User;
use App\Services\Rollup\FormulaEvaluator;
use App\Services\Rollup\PolicyRollupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\PolicyRollupSchema;
use Tests\TestCase;

class PolicyExpiryTest extends TestCase
{
    use PolicyRollupSchema;

    private const PER_PERSON = 500000;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootRollupDatabase();
        $this->admin = $this->makeUser(1, 1);
        $this->makeUser(2, 2, 1);
        $this->makeUser(3, 2, 2);
        $this->makeUser(4, 2, 1, true);
        DB::table('departments')->insert(['id' => 1, 'code' => 'MOT', 'name' => 'Motor']);
        DB::table('products')->insert([
            'id' => 1, 'department_id' => 1, 'product_name' => 'Private Vehicle', 'short_form' => 'PVT',
            'policy_form_fields' => json_encode([
                ['value' => 'passenger', 'label' => 'Passenger', 'control' => 'input', 'type' => 'number'],
                ['value' => 'passenger_sum_insured', 'label' => 'Passengers Sum Insured', 'control' => 'input', 'type' => 'number',
                    'defaultValue' => '@passenger *@settings_per_person'],
                ['value' => 'rate', 'label' => 'Premium Rate', 'control' => 'input', 'type' => 'number'],
            ]),
        ]);
        DB::table('department_lookup_settings')->insert(['department_id' => 1, 'key' => 'per_person', 'value' => self::PER_PERSON]);
        DB::table('clients')->insert(['id' => 1, 'c_name' => 'Ram Bahadur', 'c_phone' => '9800000000']);
    }

    private function policy(int $passengers, array $attributes = []): int
    {
        return $this->insertPolicy($attributes + [
            'policy_number' => 'POL-1', 'document_no' => 'DOC-1',
            'policy_summary' => json_encode(['premium_total' => ['amount' => $passengers * 100]]),
        ], ['passenger' => $passengers, 'passenger_sum_insured' => $passengers * self::PER_PERSON, 'rate' => 7,
            'development_officer' => '2', 'vehicle_registration_no' => ['display' => 'BA 1 PA 2'], 'motorcycle_insurance_type' => 'Comprehensive']);
    }

    private function publish(): void
    {
        $analysis = (new PolicyRollupService())->analysis(1);
        $this->publishRules(1, $analysis, array_map(fn ($info) => $info['default_rule'], $analysis['fields']));
    }

    private function request(array $input = [], ?User $user = null): Request
    {
        $request = Request::create('/', 'POST', $input);
        $request->setUserResolver(fn () => $user ?? $this->admin);

        return $request;
    }

    private function renew(int $id, array $extra = []): array
    {
        return app(PolicyController::class)->renewPolicy($this->request($extra + [
            'effective_date' => now()->addDays(11)->toDateString(), 'expiry_date' => now()->addDays(376)->toDateString(),
        ]), $id)->getData(true);
    }

    private function data(int $id): array
    {
        return json_decode(DB::table('policies')->where('id', $id)->value('policy_data'), true);
    }

    private function listing(array $query = [], ?User $user = null): array
    {
        return app()->make(PolicyExpiryController::class)->index(
            $this->request($query, $user), app(\App\Services\PolicyExpiryService::class),
        )->getData(true);
    }

    public function test_renewal_adds_additional_passengers_and_shows_only_the_net_value(): void
    {
        $this->publish();
        $id = $this->policy(40);
        $this->policy(10, ['parent_policy_id' => $id, 'policy_type' => 'additional_policy']);

        $renewal = $this->renew($id);

        $this->assertSame(50, $this->data($renewal['id'])['passenger']);
        $this->assertSame(50 * self::PER_PERSON, $this->data($renewal['id'])['passenger_sum_insured']);
        $this->assertSame(7, $this->data($renewal['id'])['rate']);
        $this->assertSame([], $renewal['warnings']);
        $this->assertSame(2, DB::table('policy_rollup_traces')->where('policy_id', $renewal['id'])->count());
    }

    public function test_renewal_deducts_refunded_passengers(): void
    {
        $this->publish();
        $id = $this->policy(40);
        $this->policy(10, ['parent_policy_id' => $id, 'policy_type' => 'refund_policy']);

        $renewal = $this->renew($id);

        $this->assertSame(30, $this->data($renewal['id'])['passenger']);
        $this->assertSame(30 * self::PER_PERSON, $this->data($renewal['id'])['passenger_sum_insured']);
    }

    public function test_additional_policy_starts_empty(): void
    {
        $this->publish();
        $id = $this->policy(40);

        $endorsement = $this->renew($id, ['policy_type' => 'additional_policy', 'reset_sum_insured' => true]);

        $this->assertSame(0, $this->data($endorsement['id'])['passenger']);
        $this->assertSame(0, $this->data($endorsement['id'])['passenger_sum_insured']);
        $this->assertSame(7, $this->data($endorsement['id'])['rate']);
    }

    public function test_default_rules_apply_without_publishing(): void
    {
        $id = $this->policy(40);
        $this->policy(10, ['parent_policy_id' => $id, 'policy_type' => 'additional_policy']);

        $renewal = $this->renew($id);

        $this->assertSame(50, $this->data($renewal['id'])['passenger']);
        $this->assertSame([], $renewal['warnings']);
    }

    public function test_saving_an_existing_notice_keeps_its_own_days_but_rejects_another_rules_days(): void
    {
        $controller = app(PolicyExpiryController::class);
        $input = fn (int $days) => $this->request(['days_before' => $days, 'title' => 'T', 'message' => 'M', 'enabled' => true]);
        $thirty = DB::table('policy_expiry_notification_rules')->where('days_before', 30)->value('id');

        $controller->storeRule($input(7));
        $this->assertSame(200, $controller->updateRule($input(30), $thirty)->getStatusCode());

        $this->expectException(ValidationException::class);
        $controller->storeRule($input(30));
    }

    public function test_publishing_through_settings_activates_the_rules(): void
    {
        $controller = app(PolicyRollupSettingController::class);
        $rules = [['field_key' => 'passenger', 'table_key' => '', 'rule' => 'add_deduct']];

        $controller->save($this->request(['rules' => $rules]), 1);
        $this->assertSame(0, (new PolicyRollupService())->published(1)['version'], 'A draft must not be active');
        $controller->save($this->request(['rules' => $rules, 'publish' => true]), 1);

        $this->assertSame(1, (new PolicyRollupService())->published(1)['version']);
        $controller->save($this->request(['rules' => $rules, 'publish' => true]), 1);
        $this->assertSame(2, (new PolicyRollupService())->published(1)['version']);
    }

    public function test_calculated_fields_cannot_be_set_to_add_deduct(): void
    {
        $this->expectException(ValidationException::class);

        app(PolicyRollupSettingController::class)->save($this->request([
            'rules' => [['field_key' => 'passenger_sum_insured', 'rule' => 'add_deduct']],
        ]), 1);
    }

    public function test_expiry_row_shows_chain_totals_and_columns(): void
    {
        $this->publish();
        $id = $this->policy(40);
        $this->policy(10, ['parent_policy_id' => $id, 'policy_type' => 'additional_policy', 'document_no' => 'DOC-2']);
        $this->policy(5, ['parent_policy_id' => $id, 'policy_type' => 'refund_policy', 'document_no' => 'DOC-3']);
        $this->policy(99, ['parent_policy_id' => $id, 'policy_type' => 'additional_policy', 'verified_at' => null]);

        $rows = $this->listing()['data'];

        $this->assertCount(1, $rows);
        $this->assertSame('Ram Bahadur', $rows[0]['insured_name']);
        $this->assertSame('User 2', $rows[0]['field_officer']);
        $this->assertSame('BA 1 PA 2', $rows[0]['vehicle_no']);
        $this->assertSame('Comprehensive', $rows[0]['motor_cover_type']);
        $this->assertSame('DOC-3', $rows[0]['document_no']);
        $this->assertSame(10, $rows[0]['remaining_days']);
        $this->assertSame('expiring_soon', $rows[0]['status']);
        $this->assertEquals(45 * self::PER_PERSON, $rows[0]['previous_sum_insured'][0]['amount']);
        $this->assertEquals(45 * self::PER_PERSON, $rows[0]['renewal_sum_insured'][0]['amount']);
        $this->assertEquals(4500, $rows[0]['previous_premium']);
    }

    public function test_status_filter_default_and_branch_scope(): void
    {
        $open = $this->policy(1);
        $renewed = $this->policy(1, ['policy_number' => 'POL-2']);
        $this->policy(1, ['parent_policy_id' => $renewed, 'policy_type' => 'renewal_policy', 'policy_number' => 'POL-3',
            'policy_period_to' => now()->addYear()->toDateString()]);
        $cancelled = $this->policy(1, ['policy_number' => 'POL-4']);
        $this->policy(1, ['parent_policy_id' => $cancelled, 'policy_type' => 'cancellation_policy', 'policy_number' => 'POL-4']);
        $other = $this->policy(1, ['policy_number' => 'POL-5', 'branch_id' => 2]);
        $this->policy(1, ['policy_number' => 'DRAFT', 'verified_at' => null]);

        $this->assertEqualsCanonicalizing(['POL-1', 'POL-3', 'POL-5'], array_column($this->listing()['data'], 'policy_number'));
        $this->assertSame(['POL-4'], array_column($this->listing(['status' => 'cancelled'])['data'], 'policy_number'));
        $branchUser = User::find(2);
        $this->assertEqualsCanonicalizing(['POL-1', 'POL-3'], array_column($this->listing(['branch_id' => 2], $branchUser)['data'], 'policy_number'));
        $this->assertNotContains($other, array_column($this->listing(['policy_id' => $other], $branchUser)['data'], 'id'));
        $highlight = $this->listing(['policy_id' => $renewed, 'per_page' => 1, 'status' => 'active']);
        $this->assertSame([$renewed], array_column($highlight['data'], 'id'));
        // A notification link lists that policy alone.
        $this->assertSame([$renewed], array_column($this->listing(['policy_id' => $renewed])['data'], 'id'));
        $this->assertSame([$open], array_column($this->listing(['field_officer_id' => 2, 'to' => now()->addDays(10)->toDateString(), 'branch_id' => 1, 'status' => 'expiring_soon'])['data'], 'id'));
    }

    public function test_notices_go_to_policy_branch_and_super_admins_once_per_rule(): void
    {
        $id = $this->policy(1);

        $this->artisan('policy:send-expiry-notices')->assertSuccessful();
        $this->artisan('policy:send-expiry-notices')->assertSuccessful();

        // 10 days left: only the 15-day rule is sent, the 30-day one is logged as skipped.
        $this->assertEqualsCanonicalizing([1, 2], DB::table('notifications')->pluck('notifiable_id')->all());
        $data = json_decode(DB::table('notifications')->value('data'), true);
        $this->assertSame($id, $data['policy_id']);
        $this->assertSame('/underwriting/policy-expiry', $data['route']);
        $this->assertStringContainsString('Ram Bahadur: policy POL-1 expires on', $data['message']);
        $this->assertSame(['sent', 'skipped'], DB::table('policy_expiry_notification_logs')->orderBy('status')->pluck('status')->all());
    }

    public function test_notice_also_goes_to_the_branch_office_user_who_created_the_policy(): void
    {
        $this->policy(1, ['created_by' => 3]);

        $this->artisan('policy:send-expiry-notices')->assertSuccessful();

        $this->assertEqualsCanonicalizing([1, 2, 3], DB::table('notifications')->pluck('notifiable_id')->all());
    }

    public function test_second_notice_is_sent_when_the_next_window_is_reached_and_dry_run_sends_nothing(): void
    {
        $this->policy(1, ['policy_period_to' => now()->addDays(25)->toDateString()]);
        $this->artisan('policy:send-expiry-notices', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, DB::table('notifications')->count());

        $this->artisan('policy:send-expiry-notices')->assertSuccessful();
        $this->travel(11)->days();
        $this->artisan('policy:send-expiry-notices')->assertSuccessful();

        $this->assertSame(4, DB::table('notifications')->count());
    }

    public function test_approved_policy_cannot_be_edited_even_by_super_admin(): void
    {
        $id = $this->policy(40);
        $before = (array) DB::table('policies')->find($id);

        foreach ([['policy_id' => $id], ['document_no' => 'DOC-1']] as $target) {
            try {
                app(PolicyController::class)->storePolicy($this->request($target + ['client_id' => 1, 'policy_data' => ['passenger' => 1]]));
                $this->fail('An approved policy was saved.');
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $this->assertSame(423, $e->getStatusCode());
            }
        }

        $this->assertEquals($before, (array) DB::table('policies')->find($id));
    }

    public function test_days_below_filter_includes_expired_and_sorts_by_remaining_days(): void
    {
        foreach (['LATER' => 45, 'SOON' => 44, 'EXPIRED' => -3] as $number => $days) {
            $this->policy(1, ['policy_number' => $number, 'policy_period_to' => now()->addDays($days)->toDateString()]);
        }

        $this->assertSame(['EXPIRED', 'SOON'], array_column($this->listing(['days_below' => 45])['data'], 'policy_number'));
    }

    public function test_refund_removes_only_a_matching_table_row(): void
    {
        $calculator = new \App\Services\Rollup\PolicyRollupCalculator(\App\Services\Rollup\FormFieldAnalyzer::analyze([
            ['value' => 'people', 'label' => 'People', 'allowAddRow' => true, 'columns' => [['value' => 'name', 'control' => 'input', 'type' => 'text']]],
        ]), []);
        $document = fn (int $id, int $sign, array $names) => ['policy_id' => $id, 'sign' => $sign,
            'data' => ['people' => array_map(fn ($name) => ['name' => $name], $names)]];
        $base = $document(1, 1, ['Ram', 'Sita', 'Hari']);

        $result = $calculator->combine($base['data'], $base, [$document(2, -1, ['sita']), $document(3, -1, ['Gita'])]);

        $this->assertSame(['Ram', 'Hari'], array_column($result['data']['people'], 'name'));
        $this->assertStringContainsString('matches no existing row', $result['warnings'][0]);
    }

    public function test_text_field_mirroring_another_value_is_not_rewritten(): void
    {
        $calculator = new \App\Services\Rollup\PolicyRollupCalculator(\App\Services\Rollup\FormFieldAnalyzer::analyze([
            ['value' => 'phone', 'label' => 'Phone', 'control' => 'input', 'type' => 'text'],
            ['value' => 'contact', 'label' => 'Contact', 'control' => 'input', 'type' => 'text', 'defaultValue' => '@phone'],
        ]), []);
        $data = ['phone' => '0098', 'contact' => '0098'];

        $this->assertSame($data, $calculator->combine($data, ['policy_id' => 1, 'data' => $data], [])['data']);
    }

    public function test_formula_evaluator_rejects_what_it_cannot_evaluate(): void
    {
        $resolve = fn () => 200.0;

        $this->assertSame(210.0, FormulaEvaluator::evaluate('@a+(@a * 5%)', $resolve));
        $this->assertNull(FormulaEvaluator::evaluate('ceilmonths(@a-@b)', $resolve));
        $this->assertNull(FormulaEvaluator::evaluate('system("ls")', $resolve));
    }
}
