<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\PolicyController;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TaxInvoicePrintHistoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'tax_invoice_print_test',
            'database.connections.tax_invoice_print_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('tax_invoice_print_test');

        Schema::create('policies', function (Blueprint $table) {
            $table->id();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('tax_invoice_downloaded_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('tax_invoice_print_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('policy_id');
            $table->unsignedBigInteger('printed_by')->nullable();
            $table->timestamp('printed_at');
        });
    }

    public function test_first_print_and_reprints_receive_sequential_copy_details(): void
    {
        $policyId = DB::table('policies')->insertGetId(['verified_at' => now()]);
        $request = $this->requestAsUser();
        $controller = app(PolicyController::class);

        $first = $controller->printTaxInvoice($request, $policyId)->getData(true);
        $second = $controller->printTaxInvoice($request, $policyId)->getData(true);
        $third = $controller->printTaxInvoice($request, $policyId)->getData(true);

        $this->assertTrue($first['first_print']);
        $this->assertNull($first['copy_number']);
        $this->assertFalse($second['first_print']);
        $this->assertSame(1, $second['copy_number']);
        $this->assertSame(2, $third['copy_number']);
        $this->assertSame(3, DB::table('tax_invoice_print_histories')->where('policy_id', $policyId)->count());
        $this->assertSame(17, DB::table('tax_invoice_print_histories')->where('policy_id', $policyId)->value('printed_by'));
        $this->assertNotNull(DB::table('policies')->where('id', $policyId)->value('tax_invoice_downloaded_at'));
    }

    public function test_unapproved_policy_cannot_be_printed(): void
    {
        $policyId = DB::table('policies')->insertGetId([]);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        app(PolicyController::class)->printTaxInvoice($this->requestAsUser(), $policyId);
    }

    private function requestAsUser(): Request
    {
        $user = new User();
        $user->id = 17;
        $request = Request::create('/api/tax-invoices/1/print', 'POST');
        $request->setUserResolver(fn () => $user);

        return $request;
    }
}
