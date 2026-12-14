<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\PolicyController;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PolicyCancellationEndorsementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'policy_cancellation_test',
            'database.connections.policy_cancellation_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
        ]);
        DB::purge('policy_cancellation_test');

        Schema::create('policies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('client_id')->nullable();
            $table->unsignedBigInteger('parent_policy_id')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('fiscal_year_id')->nullable();
            $table->string('policy_number')->nullable();
            $table->string('document_no')->nullable();
            $table->string('document_type')->nullable();
            $table->string('endorsement_no')->nullable();
            $table->string('policy_type')->nullable();
            $table->string('endorsement_type')->nullable();
            $table->date('policy_period_from')->nullable();
            $table->date('policy_period_to')->nullable();
            $table->text('policy_data')->nullable();
            $table->text('warranties')->nullable();
            $table->unsignedInteger('status')->default(0);
            $table->boolean('is_pending')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->date('issue_date_ad')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->timestamp('deleted_at')->nullable();
        });
        Schema::create('policy_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('policy_id')->nullable();
            $table->unsignedBigInteger('client_id')->nullable();
            $table->string('policy_number')->nullable();
            $table->string('document_no')->nullable();
            $table->string('document_type')->nullable();
            $table->string('policy_type')->nullable();
            $table->string('endorsement_type')->nullable();
            $table->text('document_data')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
        Schema::create('numbering_settings', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->text('components')->nullable();
            $table->text('codes')->nullable();
            $table->string('separator');
            $table->unsignedInteger('sequence_length');
            $table->timestamps();
        });
        Schema::create('numbering_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->unsignedBigInteger('current_value');
            $table->timestamps();
        });
        Schema::create('lookup_types', function (Blueprint $table) {
            $table->id();
            $table->string('code');
        });
        Schema::create('lookup_values', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lookup_type_id');
            $table->string('code')->nullable();
            $table->string('value_en')->nullable();
            $table->boolean('is_active')->default(true);
        });
        foreach (['branches' => 'branch_code', 'departments' => 'code', 'products' => 'short_form', 'fiscal_years' => 'fiscal_year'] as $name => $column) {
            Schema::create($name, function (Blueprint $table) use ($column) {
                $table->id();
                $table->string($column);
                $table->timestamps();
            });
        }
    }

    public function test_cancellation_copies_values_unchanged(): void
    {
        $policyData = [
            'sum_insured' => 500000,
            'declared_price_excluding_others_goods' => 450000,
            'declared_value_of_others_property' => 50000,
            'passengers' => 4,
            'warranties' => ['w1' => 'Keep me'],
        ];
        $sourceId = DB::table('policies')->insertGetId([
            'client_id' => 1,
            'verified_at' => '2026-01-02 10:00:00',
            'policy_number' => 'POL-1',
            'policy_type' => 'fresh_policy',
            'policy_period_from' => '2026-01-01',
            'policy_period_to' => '2026-12-31',
            'policy_data' => json_encode($policyData),
            'warranties' => json_encode(['w1' => 'Keep me']),
        ]);

        $user = new User();
        $user->id = 1;
        $user->setRelation('roles', collect());
        $request = Request::create('/', 'POST', [
            'effective_date' => '2027-01-01',
            'expiry_date' => '2028-01-01',
            'policy_type' => 'cancellation_policy',
        ]);
        $request->setUserResolver(fn () => $user);

        $created = app(PolicyController::class)->renewPolicy($request, $sourceId)->getData(true);

        $row = DB::table('policies')->where('id', $created['id'])->first();
        $data = json_decode($row->policy_data, true);
        $this->assertSame('cancellation_policy', $row->policy_type);
        $this->assertSame($sourceId, (int) $row->parent_policy_id);
        $this->assertSame('2026-01-01', $row->policy_period_from);
        $this->assertSame('2026-12-31', $row->policy_period_to);
        $this->assertSame(['w1' => 'Keep me'], json_decode($row->warranties, true));
        $this->assertEquals(500000, $data['sum_insured']);
        $this->assertEquals(450000, $data['declared_price_excluding_others_goods']);
        $this->assertEquals(50000, $data['declared_value_of_others_property']);
        $this->assertEquals(4, $data['passengers']);
        $this->assertSame(['w1' => 'Keep me'], $data['warranties']);
        $this->assertSame('cancellation_policy', $data['policy_type']);
    }

    public function test_schedule_reference_is_previous_endorsement_else_original_policy(): void
    {
        $base = ['policy_number' => 'POL-1', 'product_id' => 1];
        $originalId = DB::table('policies')->insertGetId($base + [
            'policy_type' => 'fresh_policy', 'issue_date_ad' => '2026-01-01', 'verified_at' => '2026-01-02 10:00:00',
        ]);
        $firstId = DB::table('policies')->insertGetId($base + [
            'parent_policy_id' => $originalId, 'policy_type' => 'additional_policy',
        ]);
        $reference = fn (int $id) => (function (object $policy) {
            return $this->endorsementScheduleReference($policy);
        })->call(app(PolicyController::class), DB::table('policies')->find($id));

        $first = $reference($firstId);
        $this->assertNull($first['previous_endorsement']);
        $this->assertSame('2026-01-01', $first['original_policy']['issue_date_ad']);

        DB::table('policies')->where('id', $firstId)->update([
            'endorsement_no' => 'ADD/1', 'verified_at' => '2026-02-01 10:00:00', 'approved_at' => '2026-02-01 10:00:00',
        ]);
        // Siblings: the second endorsement is copied from the original policy too.
        $secondId = DB::table('policies')->insertGetId($base + [
            'parent_policy_id' => $originalId, 'policy_type' => 'refund_policy',
        ]);
        $second = $reference($secondId);
        $this->assertSame('ADD/1', $second['previous_endorsement']['endorsement_no']);
        $this->assertSame('2026-02-01 10:00:00', $second['previous_endorsement']['approved_at']);

        $this->assertNull($reference($originalId));
    }
}
