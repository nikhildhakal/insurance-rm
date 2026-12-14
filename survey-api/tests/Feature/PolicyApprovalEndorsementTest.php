<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\PolicyApprovalController;
use App\Models\Policy;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PolicyApprovalEndorsementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'policy_approval_endorsement_test',
            'database.connections.policy_approval_endorsement_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('policy_approval_endorsement_test');

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
        });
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
            $table->string('endorsement_no')->nullable();
            $table->string('policy_type')->nullable();
            $table->string('endorsement_type')->nullable();
            $table->text('policy_data')->nullable();
            $table->text('policy_summary')->nullable();
            $table->unsignedInteger('status')->default(0);
            $table->text('rejection_remarks')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('tax_invoice_generated_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });
        Schema::create('policy_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('policy_id')->nullable();
            $table->unsignedBigInteger('client_id')->nullable();
            $table->string('policy_number')->nullable();
            $table->string('document_no')->nullable();
            $table->string('document_type')->nullable();
            $table->timestamps();
        });
        Schema::create('tax_invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('policy_id');
            $table->string('document_no')->nullable();
        });
        Schema::create('policy_approval_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('policy_id');
            $table->string('status');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('updated_at')->nullable();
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
        foreach (['branches' => 'branch_code', 'departments' => 'code', 'products' => 'short_form', 'fiscal_years' => 'fiscal_year'] as $name => $column) {
            Schema::create($name, function (Blueprint $table) use ($column) {
                $table->id();
                $table->string($column);
                $table->timestamps();
                $table->softDeletes();
            });
        }
        DB::table('branches')->insert(['id' => 1, 'branch_code' => '104']);
        DB::table('departments')->insert(['id' => 1, 'code' => 'MOT']);
        DB::table('products')->insert(['id' => 1, 'short_form' => 'MCY']);
        DB::table('fiscal_years')->insert(['id' => 1, 'fiscal_year' => '2083-084']);

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
        });
        Schema::create('model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('model_id');
            $table->string('model_type');
        });

        DB::table('clients')->insert(['id' => 1]);
        DB::table('roles')->insert(['id' => 1, 'name' => 'super_admin']);
        DB::table('model_has_roles')->insert(['role_id' => 1, 'model_id' => 1, 'model_type' => User::class]);
    }

    public function test_parent_linked_non_renewal_policies_reuse_parent_number_on_approval(): void
    {
        $controller = app(PolicyApprovalController::class);
        $user = new User();
        $user->id = 1;

        foreach ([
            'additional_policy',
            'refund_policy',
            'cancellation_policy',
            Policy::POLICY_TYPE_ENDORSEMENT,
            Policy::POLICY_TYPE_NIL_ENDORSEMENT,
            Policy::POLICY_TYPE_OWNERSHIP_TRANSFER,
        ] as $policyType) {
            $parentId = DB::table('policies')->insertGetId([
                'client_id' => 1,
                'policy_number' => 'PARENT-' . $policyType,
                'policy_type' => 'fresh_policy',
            ]);
            $childId = DB::table('policies')->insertGetId([
                'client_id' => 1,
                'parent_policy_id' => $parentId,
                'policy_number' => 'UNRELATED-' . $policyType,
                'policy_type' => $policyType,
                'policy_data' => '{}',
            ]);
            DB::table('policy_documents')->insert([
                'policy_id' => $childId,
                'client_id' => 1,
                'policy_number' => null,
            ]);

            $request = Request::create('/api/policies/' . $childId . '/approve', 'POST');
            $request->setUserResolver(fn () => $user);
            $response = $controller->approve($request, $childId);

            $this->assertSame('PARENT-' . $policyType, $response->getData()->policy_number);
            $this->assertSame(
                'PARENT-' . $policyType,
                DB::table('policies')->where('id', $childId)->value('policy_number'),
            );
            $this->assertSame(
                'PARENT-' . $policyType,
                DB::table('policy_documents')->where('policy_id', $childId)->value('policy_number'),
            );
        }
    }

    public function test_parent_linked_policy_cannot_be_approved_without_parent_number(): void
    {
        $parentId = DB::table('policies')->insertGetId([
            'client_id' => 1,
            'policy_type' => 'fresh_policy',
        ]);
        $childId = DB::table('policies')->insertGetId([
            'client_id' => 1,
            'parent_policy_id' => $parentId,
            'policy_type' => 'additional_policy',
            'policy_data' => '{}',
        ]);
        $request = Request::create('/api/policies/' . $childId . '/approve', 'POST');
        $user = new User();
        $user->id = 1;
        $request->setUserResolver(fn () => $user);

        try {
            app(PolicyApprovalController::class)->approve($request, $childId);
            $this->fail('Approval should require the parent policy number.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('policy_number', $exception->errors());
        }

        $this->assertNull(DB::table('policies')->where('id', $childId)->value('policy_number'));
    }

    public function test_approved_fresh_policy_document_number_becomes_policy_number(): void
    {
        $id = DB::table('policies')->insertGetId([
            'client_id' => 1,
            'policy_number' => '1/104/MOT/MCY/01/000001/2083-084',
            'document_no' => 'MOT/MCY/DRAFT/104/000001/2083-084',
            'policy_type' => 'fresh_policy',
            'policy_summary' => json_encode(['total' => ['amount' => 10]]),
            'policy_data' => '{}',
        ]);
        DB::table('policy_documents')->insert(['policy_id' => $id, 'document_no' => 'MOT/MCY/DRAFT/104/000001/2083-084', 'document_type' => 'draft']);

        $this->approve($id);

        $this->assertSame('1/104/MOT/MCY/01/000001/2083-084', DB::table('policies')->value('document_no'));
        $this->assertSame('1/104/MOT/MCY/01/000001/2083-084', DB::table('policy_documents')->value('document_no'));
        $this->assertNull(DB::table('policies')->value('endorsement_no'));
    }

    public function test_approved_endorsements_get_prefixed_03_endorsement_numbers(): void
    {
        $parentId = DB::table('policies')->insertGetId(['client_id' => 1, 'policy_number' => 'PARENT', 'policy_type' => 'fresh_policy']);
        $cases = [
            ['additional_policy', null, 'ADD'],
            ['refund_policy', null, 'REF'],
            ['cancellation_policy', null, 'CAN'],
            ['ownership_transfer', 'ownership_transfer_endorsement', 'OWN'],
            ['nil_endorsement', 'nil_endorsement', 'NIL'],
        ];
        foreach ($cases as $index => [$policyType, $endorsementType, $prefix]) {
            $id = DB::table('policies')->insertGetId([
                'client_id' => 1, 'parent_policy_id' => $parentId, 'policy_type' => $policyType, 'endorsement_type' => $endorsementType,
                'department_id' => 1, 'product_id' => 1, 'branch_id' => 1, 'fiscal_year_id' => 1,
                'document_no' => "DRAFT-$prefix", 'policy_data' => '{}',
            ]);

            $this->approve($id);

            $row = DB::table('policies')->find($id);
            $this->assertSame(sprintf('104/MOT/MCY/%s/03/%06d/2083-084', $prefix, $index + 1), $row->endorsement_no);
            $this->assertSame('PARENT', $row->policy_number);
            // Kept: screens still look records up by it; the list hides it.
            $this->assertSame("DRAFT-$prefix", $row->document_no);
        }
    }

    private function approve(int $id): void
    {
        $user = new User();
        $user->id = 1;
        $request = Request::create('/api/policies/' . $id . '/approve', 'POST');
        $request->setUserResolver(fn () => $user);
        app(PolicyApprovalController::class)->approve($request, $id);
    }
}
