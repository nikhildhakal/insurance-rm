<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\PolicyController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PolicyCalculationSnapshotTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'policy_snapshot_test',
            'database.connections.policy_snapshot_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('policy_snapshot_test');

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
        });
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('branch_name_english')->nullable();
            $table->string('branch_name_nepali')->nullable();
            $table->string('branch_code')->nullable();
        });
        Schema::create('policies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('client_id');
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('fiscal_year_id')->nullable();
            $table->string('policy_number')->nullable();
            $table->text('policy_data')->nullable();
            $table->text('risk_premium')->nullable();
            $table->text('calculation_result')->nullable();
            $table->unsignedInteger('formula_setting_id')->nullable();
            $table->unsignedInteger('formula_settings_version')->nullable();
            $table->text('warranties')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->boolean('is_pending')->default(false);
            $table->text('policy_summary')->nullable();
            $table->string('policy_type')->nullable();
            $table->unsignedBigInteger('parent_policy_id')->nullable();
        });

        DB::table('clients')->insert(['id' => 1]);
    }

    public function test_latest_policy_prefers_risk_premium_and_falls_back_to_legacy_result(): void
    {
        $legacy = [['field_key' => 'basic_premium', 'premium_amount' => 100]];
        $current = [['field_key' => 'basic_premium', 'premium_amount' => 125]];

        DB::table('policies')->insert([
            'client_id' => 1,
            'policy_data' => json_encode(['department_id' => 1, 'product_id' => 1]),
            'risk_premium' => json_encode($current),
            'calculation_result' => json_encode($legacy),
        ]);

        $response = app(PolicyController::class)->latestPolicy(
            Request::create('/api/policies/latest', 'GET', ['client_id' => 1]),
        );
        $this->assertSame(125, $response->getData()->risk_premium[0]->premium_amount);

        DB::table('policies')->update([
            'risk_premium' => null,
            'calculation_result' => json_encode($legacy),
        ]);

        $response = app(PolicyController::class)->latestPolicy(
            Request::create('/api/policies/latest', 'GET', ['client_id' => 1]),
        );
        $this->assertSame(100, $response->getData()->risk_premium[0]->premium_amount);
    }
}
