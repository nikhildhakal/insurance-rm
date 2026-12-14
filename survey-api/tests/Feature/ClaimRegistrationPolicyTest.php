<?php

namespace Tests\Feature;

use App\Http\Controllers\ClaimRegistrationController;
use App\Http\Controllers\DeputationController;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ClaimRegistrationPolicyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'claim_registration_test',
            'database.connections.claim_registration_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
        ]);
        DB::purge('claim_registration_test');

        $this->table('users', ['name', 'deleted_at']);
        $this->table('client_kyc_details', ['client_id', 'deleted_at']);
        $this->table('roles', ['name', 'guard_name']);
        $this->table('model_has_roles', ['role_id', 'model_type', 'model_id']);
        $this->table('clients', ['created_by', 'surveyor_id', 'c_name', 'code', 'c_address', 'c_phone', 'email', 'deleted_at']);
        $this->table('policies', ['policy_number', 'client_id', 'department_id', 'product_id', 'policy_data', 'type_of_coverage', 'policy_period_from', 'policy_period_to', 'verified_at', 'deleted_at']);
        $this->table('departments', ['name', 'code', 'is_enabled', 'sync_key']);
        $this->table('products', ['department_id', 'product_name', 'short_form', 'is_enabled', 'sync_key', 'deleted_at']);
        $this->table('claims', ['client_id', 'policy_detail_id', 'claim_type_id', 'created_by', 'insurer', 'damage_id', 'estimated_loss', 'loss_reason', 'remarks', 'deputation_date', 'claim_no', 'claim_type_code', 'department', 'class_code', 'deleted_at']);
        $this->table('claim_policy_details', ['claim_id', 'policy_id', 'policy_no', 'period_cover_start', 'period_cover_end', 'sum_insured', 'vehicle_number', 'deleted_at']);
        $this->table('claim_types', ['name', 'display_name', 'description']);
        $this->table('damage_types', ['name', 'display_name']);
        $this->table('claim_statuses', ['claim_id', 'claim_registration', 'claim_registration_at', 'registered_by']);

        DB::table('users')->insert(['id' => 1, 'name' => 'Officer']);
        DB::table('departments')->insert([
            ['id' => 1, 'name' => 'Motor Insurance', 'code' => 'MOT', 'is_enabled' => 1],
            ['id' => 2, 'name' => 'Marine Insurance', 'code' => 'MRI', 'is_enabled' => 1],
        ]);
        DB::table('products')->insert([
            ['id' => 10, 'department_id' => 1, 'product_name' => 'Motorcycle', 'short_form' => 'MCY', 'is_enabled' => 1],
            ['id' => 20, 'department_id' => 2, 'product_name' => 'Cargo', 'short_form' => 'MCG', 'is_enabled' => 1],
        ]);
        DB::table('clients')->insert(['id' => 5, 'c_name' => 'Kumari Bank', 'c_address' => 'Bafal', 'c_phone' => '9812345114']);
        $this->policy(['id' => 100]);
    }

    private function table(string $name, array $columns): void
    {
        Schema::create($name, function (Blueprint $table) use ($columns) {
            $table->id();
            foreach ($columns as $column) {
                $table->text($column)->nullable();
            }
            $table->timestamps();
        });
    }

    private function policy(array $attributes): void
    {
        DB::table('policies')->insert($attributes + [
            'policy_number' => 'P/1', 'client_id' => 5, 'department_id' => 1, 'product_id' => 10,
            'policy_data' => json_encode(['sum_insured' => 5000, 'vehicle_registration_no' => 'BA 1 PA 2']),
            'policy_period_from' => '2026-01-01', 'policy_period_to' => '2027-01-01', 'verified_at' => '2026-01-01 00:00:00',
        ]);
    }

    private function lookup(string $number): array
    {
        $response = app(ClaimRegistrationController::class)->policy(
            Request::create('/', 'GET', ['policy_number' => $number]),
        );

        return $response->getData(true);
    }

    private function register(array $data)
    {
        $user = (new User())->forceFill(['id' => 1]);
        $this->actingAs($user);
        $request = Request::create('/', 'POST', $data + ['insurer' => 'Insurer', 'damage' => 'OD', 'claim_type_code' => '71']);

        return app(DeputationController::class)->store($request);
    }

    public function test_lookup_returns_the_policy_client_department_and_class(): void
    {
        $result = $this->lookup(' P/1 ');

        $this->assertTrue($result['found']);
        $this->assertSame(100, $result['policy_id']);
        $this->assertSame('Kumari Bank', $result['client']['name']);
        $this->assertSame('MOT', $result['department']['code']);
        $this->assertSame('MCY', $result['product']['short_form']);
    }

    public function test_lookup_treats_unapproved_deleted_and_partial_numbers_as_not_found(): void
    {
        $this->policy(['id' => 101, 'policy_number' => 'DRAFT/1', 'verified_at' => null]);
        $this->policy(['id' => 102, 'policy_number' => 'GONE/1', 'deleted_at' => '2026-02-01 00:00:00']);

        foreach (['DRAFT/1', 'GONE/1', 'P/', 'BA 1 PA 2'] as $number) {
            $this->assertFalse($this->lookup($number)['found'], $number);
        }
    }

    public function test_lookup_uses_the_latest_approved_record_for_a_shared_number(): void
    {
        $this->policy(['id' => 103]);
        $this->policy(['id' => 104, 'verified_at' => null]);

        $this->assertSame(103, $this->lookup('P/1')['policy_id']);
    }

    public function test_registration_with_a_policy_reuses_its_client_and_links_it(): void
    {
        $response = $this->register([
            'policy_id' => 100, 'policy_number' => 'tampered', 'client_name' => 'Someone Else',
            'department_id' => 2, 'product_id' => 20,
        ]);

        $this->assertSame(201, $response->getStatusCode(), $response->getContent());
        $this->assertSame(1, DB::table('clients')->count());
        $claim = DB::table('claims')->first();
        $detail = DB::table('claim_policy_details')->first();
        $this->assertEquals(5, $claim->client_id);
        $this->assertSame(['MOT', 'MCY'], [$claim->department, $claim->class_code]);
        $this->assertSame('Automobile', $claim->loss_reason);
        $this->assertEquals($detail->id, $claim->policy_detail_id);
        $this->assertEquals($claim->id, $detail->claim_id);
        $this->assertEquals(100, $detail->policy_id);
        $this->assertSame(['P/1', 'BA 1 PA 2'], [$detail->policy_no, $detail->vehicle_number]);
        $this->assertEquals(5000, $detail->sum_insured);
    }

    public function test_motor_damage_follows_the_policy_coverage(): void
    {
        DB::table('damage_types')->insert([
            ['id' => 1, 'name' => 'od', 'display_name' => 'OD'],
            ['id' => 2, 'name' => 'tp', 'display_name' => 'TP'],
            ['id' => 3, 'name' => 'od_tp', 'display_name' => 'OD & TP'],
        ]);
        $this->policy(['id' => 105, 'policy_number' => 'C/1', 'type_of_coverage' => 'Comprehensive']);
        $this->policy(['id' => 106, 'policy_number' => 'T/1', 'type_of_coverage' => 'Third Party']);

        $this->assertSame('Third Party', $this->lookup('T/1')['type_of_coverage']);
        // The submitted damage is ignored when the policy states its coverage.
        $this->register(['policy_id' => 105, 'damage' => 'TP', 'damage_id' => null]);
        $this->register(['policy_id' => 106, 'damage' => '']);

        $this->assertEquals([3, 2], DB::table('claims')->orderBy('id')->pluck('damage_id')->all());
    }

    public function test_registration_rejects_an_unapproved_policy_id(): void
    {
        $this->policy(['id' => 101, 'verified_at' => null]);

        $this->assertSame(422, $this->register(['policy_id' => 101])->getStatusCode());
        $this->assertSame(0, DB::table('claims')->count());
    }

    public function test_manual_registration_creates_a_client_without_email(): void
    {
        $response = $this->register([
            'policy_number' => 'OLD/9', 'client_name' => 'Walk In', 'address' => 'KTM', 'phone' => '9800000000',
            'department_id' => 2, 'product_id' => 20,
        ]);

        $this->assertSame(201, $response->getStatusCode(), $response->getContent());
        $this->assertSame(2, DB::table('clients')->count());
        $claim = DB::table('claims')->first();
        $this->assertSame(['MRI', 'MCG', 'Marine Insurance'], [$claim->department, $claim->class_code, $claim->loss_reason]);
        $this->assertNull(DB::table('claim_policy_details')->value('policy_id'));
    }

    public function test_manual_registration_requires_customer_fields_and_a_matching_class(): void
    {
        $missing = $this->register(['policy_number' => 'OLD/9', 'department_id' => 2, 'product_id' => 20]);
        $mismatch = $this->register([
            'policy_number' => 'OLD/9', 'client_name' => 'Walk In', 'address' => 'KTM', 'phone' => '9800000000',
            'department_id' => 2, 'product_id' => 10,
        ]);

        $this->assertArrayHasKey('client_name', $missing->getData(true)['errors']);
        $this->assertArrayHasKey('product_id', $mismatch->getData(true)['errors']);
        $this->assertSame(0, DB::table('claims')->count());
    }

    public function test_guests_cannot_register_or_look_up_policies(): void
    {
        $this->postJson('/api/registration', [])->assertUnauthorized();
        $this->getJson('/api/claim-registration/policy?policy_number=P/1')->assertUnauthorized();
        $this->getJson('/api/claim-registration/options')->assertUnauthorized();
    }
}
