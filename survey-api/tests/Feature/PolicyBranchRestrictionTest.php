<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\PolicyController;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PolicyBranchRestrictionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'policy_branch_test',
            'database.connections.policy_branch_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
        ]);
        DB::purge('policy_branch_test');

        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->boolean('disabled')->default(false);
        });
        Schema::create('policies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('parent_policy_id')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });

        DB::table('branches')->insert([['id' => 1], ['id' => 2]]);
        DB::table('policies')->insert(['id' => 10, 'branch_id' => 2]);
    }

    private function branchUserRequest(array $data): Request
    {
        $user = new User();
        $user->branch_id = 1;
        $user->setRelation('roles', collect());

        $request = Request::create('/', 'POST', $data);
        $request->setUserResolver(fn () => $user);

        return $request;
    }

    private function assertForbidden(callable $action): void
    {
        try {
            $action();
            $this->fail('Expected a 403 response.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_branch_user_cannot_create_a_policy_for_another_branch(): void
    {
        $this->assertForbidden(fn () => app(PolicyController::class)->storePolicy(
            $this->branchUserRequest(['branch_id' => 2, 'policy_data' => ['a' => 1]]),
        ));
    }

    public function test_branch_user_cannot_renew_another_branches_policy(): void
    {
        $this->assertForbidden(fn () => app(PolicyController::class)->renewPolicy(
            $this->branchUserRequest(['effective_date' => '2026-01-01', 'expiry_date' => '2027-01-01']),
            10,
        ));
    }
}
