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

class CreditNotePrintHistoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'credit_note_print_test',
            'database.connections.credit_note_print_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('credit_note_print_test');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
        });
        Schema::create('policies', function (Blueprint $table) {
            $table->id();
            $table->timestamp('credit_note_generated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });
        DB::table('users')->insert(['id' => 17]);

        (require database_path('migrations/2026_12_23_000001_create_credit_note_print_histories_table.php'))->up();
    }

    public function test_first_print_and_reprints_receive_sequential_copy_details(): void
    {
        $policyId = DB::table('policies')->insertGetId(['credit_note_generated_at' => now()]);
        $request = $this->requestAsUser();
        $controller = app(PolicyController::class);

        $first = $controller->printCreditNote($request, $policyId)->getData(true);
        $second = $controller->printCreditNote($request, $policyId)->getData(true);
        $third = $controller->printCreditNote($request, $policyId)->getData(true);

        $this->assertTrue($first['first_print']);
        $this->assertNull($first['copy_number']);
        $this->assertFalse($second['first_print']);
        $this->assertSame(1, $second['copy_number']);
        $this->assertSame(2, $third['copy_number']);
        $this->assertSame(3, DB::table('credit_note_print_histories')->where('policy_id', $policyId)->count());
        $this->assertSame(17, (int) DB::table('credit_note_print_histories')->where('policy_id', $policyId)->value('printed_by'));
    }

    public function test_credit_note_not_generated_cannot_be_printed(): void
    {
        $policyId = DB::table('policies')->insertGetId([]);

        try {
            app(PolicyController::class)->printCreditNote($this->requestAsUser(), $policyId);
            $this->fail('Expected a 404.');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
        $this->assertSame(0, DB::table('credit_note_print_histories')->count());
    }

    private function requestAsUser(): Request
    {
        $user = new User();
        $user->id = 17;
        $request = Request::create('/api/credit-notes/1/print', 'POST');
        $request->setUserResolver(fn () => $user);

        return $request;
    }
}
