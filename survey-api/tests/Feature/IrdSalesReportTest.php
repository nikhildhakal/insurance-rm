<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\IrdSalesReportController;
use App\Http\Controllers\Api\PremiumCollectionController;
use App\Http\Controllers\Api\SalesBookController;
use App\Models\User;
use App\Services\Reports\IrdSalesRegister;
use App\Services\Reports\SalesBook;
use App\Support\NepaliDate;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class IrdSalesReportTest extends TestCase
{
    private const IRD_MIGRATION = 'migrations/2026_12_23_000002_add_ird_fields_to_tax_invoices_and_policy_documents.php';

    private const COLUMNS = [
        'fiscal_year', 'bill_type', 'bill_no', 'ref_bill_no', 'customer_name', 'customer_pan', 'bill_date', 'nep_bill_date',
        'amount', 'discount', 'taxable_amount', 'tax_amount', 'total_amount', 'sync_with_ird', 'is_bill_printed',
        'is_bill_active', 'printed_time', 'entered_by', 'printed_by', 'is_realtime', 'payment_method',
        'vat_refund_amount', 'transaction_id', 'reason_for_return', 'branch',
    ];

    private object $migration;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'ird_sales_report_test',
            'database.connections.ird_sales_report_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('ird_sales_report_test');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
        });
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('c_name')->nullable();
        });
        Schema::create('client_kyc_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('client_id');
            $table->string('pan_vat_no')->nullable();
        });
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('branch_name_english')->nullable();
            $table->boolean('disabled')->default(false);
        });
        Schema::create('fiscal_years', function (Blueprint $table) {
            $table->id();
            $table->string('fiscal_year');
        });
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('section')->nullable();
            $table->string('key');
            $table->decimal('value_number', 20, 6)->nullable();
            $table->timestamps();
        });
        Schema::create('policies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('client_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('fiscal_year_id')->nullable();
            $table->string('policy_number')->nullable();
            $table->string('document_type')->nullable();
            $table->string('policy_type')->nullable();
            $table->string('endorsement_type')->nullable();
            $table->text('policy_summary')->nullable();
            $table->text('policy_data')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('credit_note_generated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });
        Schema::create('tax_invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('policy_id')->nullable();
            $table->unsignedBigInteger('client_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('fiscal_year_id')->nullable();
            $table->string('invoice_no')->unique();
            $table->string('policy_no')->nullable();
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->timestamps();
        });
        Schema::create('policy_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('policy_id')->nullable();
            $table->string('policy_number')->nullable();
            $table->string('document_no')->unique();
            $table->string('document_type')->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('tax_invoice_print_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('policy_id');
            $table->unsignedBigInteger('printed_by')->nullable();
            $table->timestamp('printed_at');
        });
        Schema::create('credit_note_print_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('policy_id');
            $table->unsignedBigInteger('printed_by')->nullable();
            $table->timestamp('printed_at');
        });
        Schema::create('premium_collections', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tax_invoice_id');
            $table->string('payment_mode', 30);
        });
        Schema::create('premium_collection_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('premium_collection_id');
            $table->string('method', 100);
        });

        $this->migration = require database_path(self::IRD_MIGRATION);
        $this->migration->up();

        DB::table('users')->insert([['id' => 1, 'name' => 'Asha'], ['id' => 2, 'name' => 'Bikash']]);
        DB::table('clients')->insert([['id' => 1, 'c_name' => 'Ram Bahadur'], ['id' => 2, 'c_name' => 'Sita Kumari']]);
        DB::table('client_kyc_details')->insert(['client_id' => 1, 'pan_vat_no' => '123456789']);
        DB::table('branches')->insert([['id' => 1, 'branch_name_english' => 'Head Office'], ['id' => 2, 'branch_name_english' => 'Pokhara']]);
        DB::table('fiscal_years')->insert([['id' => 1, 'fiscal_year' => '083-084'], ['id' => 2, 'fiscal_year' => '082-083']]);
    }

    public function test_migration_adds_ird_columns_with_false_defaults(): void
    {
        $invoiceId = DB::table('tax_invoices')->insertGetId(['invoice_no' => 'TI-1']);
        $documentId = DB::table('policy_documents')->insertGetId(['document_no' => 'CN-1']);
        $invoice = DB::table('tax_invoices')->find($invoiceId);
        $document = DB::table('policy_documents')->find($documentId);

        foreach ([$invoice, $document] as $row) {
            $this->assertSame(0, (int) $row->is_synced_with_ird);
            $this->assertSame(0, (int) $row->is_realtime);
            $this->assertNull($row->ird_synced_at);
            $this->assertNull($row->ird_transaction_id);
        }
        $this->assertNull($invoice->created_by);

        $this->migration->down();

        foreach (['is_synced_with_ird', 'is_realtime', 'ird_synced_at', 'ird_transaction_id'] as $column) {
            $this->assertFalse(Schema::hasColumn('tax_invoices', $column), "tax_invoices.$column");
            $this->assertFalse(Schema::hasColumn('policy_documents', $column), "policy_documents.$column");
        }
        $this->assertFalse(Schema::hasColumn('tax_invoices', 'created_by'));
        $this->assertTrue(Schema::hasColumn('policy_documents', 'created_by'));
    }

    public function test_invoice_row_has_every_column(): void
    {
        $this->invoice(['invoice_no' => 'TI-001', 'created_by' => 2]);

        $rows = $this->rows();

        $this->assertCount(1, $rows);
        $row = $rows[0];
        $this->assertSame(self::COLUMNS, array_keys($row));
        $this->assertSame('083-084', $row['fiscal_year']);
        $this->assertSame('Tax Invoice', $row['bill_type']);
        $this->assertSame('TI-001', $row['bill_no']);
        $this->assertNull($row['ref_bill_no']);
        $this->assertSame('Ram Bahadur', $row['customer_name']);
        $this->assertSame('123456789', $row['customer_pan']);
        $this->assertSame('2026-08-01', $row['bill_date']);
        $this->assertSame(NepaliDate::format('2026-08-01'), $row['nep_bill_date']);
        $this->assertSame(1000.0, $row['amount']);
        $this->assertSame(0.0, $row['discount']);
        $this->assertSame(1000.0, $row['taxable_amount']);
        $this->assertSame(130.0, $row['tax_amount']);
        $this->assertSame(1130.0, $row['total_amount']);
        $this->assertFalse($row['sync_with_ird']);
        $this->assertFalse($row['is_realtime']);
        $this->assertTrue($row['is_bill_active']);
        $this->assertSame('Bikash', $row['entered_by']);
        $this->assertSame(0.0, $row['vat_refund_amount']);
        $this->assertNull($row['transaction_id']);
        $this->assertNull($row['reason_for_return']);
        $this->assertSame('Head Office', $row['branch']);
    }

    public function test_entered_by_falls_back_to_policy_creator(): void
    {
        $this->invoice(['created_by' => null, 'policy_created_by' => 1]);

        $this->assertSame('Asha', $this->rows()[0]['entered_by']);
    }

    public function test_first_print_sets_printed_fields(): void
    {
        $printed = $this->invoice(['invoice_no' => 'TI-1']);
        $this->invoice(['invoice_no' => 'TI-2', 'created_at' => '2026-08-02 10:00:00']);
        DB::table('tax_invoice_print_histories')->insert([
            ['policy_id' => $printed, 'printed_by' => 2, 'printed_at' => '2026-08-01 11:00:00'],
            ['policy_id' => $printed, 'printed_by' => 1, 'printed_at' => '2026-08-01 10:00:00'],
            ['policy_id' => $printed, 'printed_by' => 1, 'printed_at' => '2026-08-01 12:00:00'],
        ]);

        $rows = $this->rows();

        $this->assertCount(2, $rows);
        $this->assertTrue($rows[0]['is_bill_printed']);
        $this->assertSame('2026-08-01 10:00:00', $rows[0]['printed_time']);
        $this->assertSame('Asha', $rows[0]['printed_by']);
        $this->assertFalse($rows[1]['is_bill_printed']);
        $this->assertNull($rows[1]['printed_time']);
        $this->assertNull($rows[1]['printed_by']);
    }

    public function test_payment_methods_are_distinct(): void
    {
        $this->invoice(['invoice_no' => 'TI-1']);
        $this->invoice(['invoice_no' => 'TI-2']);
        $this->invoice(['invoice_no' => 'TI-3']);
        $collected = DB::table('premium_collections')->insertGetId(['tax_invoice_id' => 1, 'payment_mode' => 'multiple']);
        DB::table('premium_collection_payments')->insert([
            ['premium_collection_id' => $collected, 'method' => 'Cash'],
            ['premium_collection_id' => $collected, 'method' => 'Cheque'],
            ['premium_collection_id' => $collected, 'method' => 'Cash'],
        ]);
        DB::table('premium_collections')->insert(['tax_invoice_id' => 2, 'payment_mode' => 'cash']);

        $methods = collect($this->rows())->pluck('payment_method', 'bill_no')->all();

        $this->assertSame(['TI-1' => 'Cash, Cheque', 'TI-2' => 'cash', 'TI-3' => null], $methods);
    }

    public function test_policy_type_filter(): void
    {
        $this->invoice(['invoice_no' => 'TI-UW', 'document_type' => null]);
        $this->invoice(['invoice_no' => 'TI-IN', 'document_type' => '51']);

        $this->assertSame(['TI-UW'], $this->billNumbers(['policy_type' => 'underwriting']));
        $this->assertSame(['TI-IN'], $this->billNumbers(['policy_type' => 'inward']));
        $this->assertSame(['TI-IN', 'TI-UW'], $this->billNumbers(['policy_type' => 'both']));
    }

    public function test_inward_without_summary_uses_our_share_premium(): void
    {
        $this->invoice([
            'document_type' => 'inward',
            'summary' => null,
            'policy_data' => ['our_share_premium' => 1000],
            'total_amount' => 0,
        ]);

        $row = $this->rows(['policy_type' => 'inward'])[0];

        $this->assertSame(1000.0, $row['amount']);
        $this->assertSame(130.0, $row['tax_amount']);
        $this->assertSame(1130.0, $row['total_amount']);
    }

    public function test_missing_summary_gives_zero_amounts(): void
    {
        $this->invoice(['summary' => null, 'total_amount' => 0]);

        $row = $this->rows()[0];

        $this->assertSame(0.0, $row['amount']);
        $this->assertSame(0.0, $row['tax_amount']);
        $this->assertSame(0.0, $row['total_amount']);
    }

    public function test_person_filter(): void
    {
        $this->invoice(['invoice_no' => 'TI-RAM', 'client_id' => 1, 'created_by' => 1]);
        $this->invoice(['invoice_no' => 'TI-SITA', 'client_id' => 2, 'created_by' => 2]);

        $this->assertSame(['TI-RAM'], $this->billNumbers(['person' => 'customer', 'person_search' => 'ram']));
        $this->assertSame(['TI-RAM'], $this->billNumbers(['person' => 'customer', 'person_search' => '1234']));
        $this->assertSame(['TI-SITA'], $this->billNumbers(['person' => 'entered_by', 'person_search' => 'bik']));
        $this->assertSame(['TI-RAM', 'TI-SITA'], $this->billNumbers(['person' => 'all', 'person_search' => 'ram']));
    }

    public function test_filters_by_fiscal_year_branch_and_inclusive_dates(): void
    {
        $this->invoice(['invoice_no' => 'TI-BEFORE', 'created_at' => '2026-07-16 23:59:59']);
        $this->invoice(['invoice_no' => 'TI-FIRST', 'created_at' => '2026-07-17 00:00:00']);
        $this->invoice(['invoice_no' => 'TI-LAST', 'created_at' => '2026-07-25 23:59:59']);
        $this->invoice(['invoice_no' => 'TI-AFTER', 'created_at' => '2026-07-26 00:00:00']);
        $this->invoice(['invoice_no' => 'TI-BRANCH2', 'created_at' => '2026-07-20 10:00:00', 'branch_id' => 2]);
        $this->invoice(['invoice_no' => 'TI-FY2', 'created_at' => '2026-07-20 10:00:00', 'fiscal_year_id' => 2]);

        $this->assertSame(['TI-FIRST', 'TI-BRANCH2', 'TI-LAST'], $this->billNumbers(['from' => '2026-07-17', 'to' => '2026-07-25']));
        $this->assertSame(['TI-FIRST', 'TI-LAST'], $this->billNumbers(['from' => '2026-07-17', 'to' => '2026-07-25', 'branch_id' => 1]));
    }

    public function test_pinned_branch_overrides_requested_branch(): void
    {
        $this->invoice(['invoice_no' => 'TI-HO', 'branch_id' => 1]);
        $this->invoice(['invoice_no' => 'TI-PKR', 'branch_id' => 2]);
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('pinnedBranchId')->andReturn(2);
        $request = Request::create('/api/ird-sales-report', 'GET', ['fiscal_year_id' => 1, 'branch_id' => 1, 'policy_type' => 'both']);
        $request->setUserResolver(fn () => $user);

        $rows = app(IrdSalesReportController::class)->index($request, app(IrdSalesRegister::class))->getData(true)['rows'];

        $this->assertSame(['TI-PKR'], array_column($rows, 'bill_no'));
    }

    public function test_soft_deleted_policy_is_excluded(): void
    {
        $this->invoice(['invoice_no' => 'TI-LIVE']);
        $this->invoice(['invoice_no' => 'TI-GONE', 'deleted_at' => '2026-08-05 10:00:00']);

        $this->assertSame(['TI-LIVE'], $this->billNumbers());
    }

    public function test_credit_note_row_has_every_column(): void
    {
        $this->creditNote(['credit_note_no' => 'CN-001']);

        $rows = $this->rows();

        $this->assertCount(1, $rows);
        $row = $rows[0];
        $this->assertSame(self::COLUMNS, array_keys($row));
        $this->assertSame('083-084', $row['fiscal_year']);
        $this->assertSame('Credit Note', $row['bill_type']);
        $this->assertSame('CN-001', $row['bill_no']);
        $this->assertNull($row['ref_bill_no']);
        $this->assertSame('Ram Bahadur', $row['customer_name']);
        $this->assertSame('123456789', $row['customer_pan']);
        $this->assertSame('2026-08-07', $row['bill_date']);
        $this->assertSame(NepaliDate::format('2026-08-07'), $row['nep_bill_date']);
        $this->assertSame(-1000.0, $row['amount']);
        $this->assertSame(0.0, $row['discount']);
        $this->assertSame(-1000.0, $row['taxable_amount']);
        $this->assertSame(-130.0, $row['tax_amount']);
        $this->assertSame(-1130.0, $row['total_amount']);
        $this->assertFalse($row['sync_with_ird']);
        $this->assertFalse($row['is_bill_printed']);
        $this->assertTrue($row['is_bill_active']);
        $this->assertSame('Bikash', $row['entered_by']);
        $this->assertNull($row['payment_method']);
        $this->assertSame('Policy cancellation', $row['reason_for_return']);
        $this->assertSame('Head Office', $row['branch']);
    }

    public function test_credit_note_amounts_are_negative_whatever_the_saved_sign(): void
    {
        $this->creditNote([
            'credit_note_no' => 'CN-REFUND',
            'policy_type' => 'refund_policy',
            'summary' => ['premium_total' => ['amount' => 500], 'vat' => ['amount' => 65], 'total' => ['amount' => 565]],
        ]);

        $row = $this->rows()[0];

        $this->assertSame(-500.0, $row['amount']);
        $this->assertSame(-65.0, $row['tax_amount']);
        $this->assertSame(-565.0, $row['total_amount']);
        $this->assertSame('Premium refund', $row['reason_for_return']);
    }

    public function test_ref_bill_is_latest_invoice_before_credit_note(): void
    {
        $this->invoice(['invoice_no' => 'TI-1', 'policy_number' => 'P-1', 'created_at' => '2026-08-01 10:00:00']);
        $this->invoice(['invoice_no' => 'TI-5', 'policy_number' => 'P-1', 'created_at' => '2026-08-05 10:00:00']);
        $this->creditNote(['credit_note_no' => 'CN-7', 'policy_number' => 'P-1', 'generated_at' => '2026-08-07 10:00:00']);
        $this->invoice(['invoice_no' => 'TI-9', 'policy_number' => 'P-1', 'created_at' => '2026-08-09 10:00:00']);

        $rows = collect($this->rows())->keyBy('bill_no');

        $this->assertSame('TI-5', $rows['CN-7']['ref_bill_no']);
        $this->assertTrue($rows['TI-1']['is_bill_active']);
        $this->assertFalse($rows['TI-5']['is_bill_active']);
        $this->assertTrue($rows['TI-9']['is_bill_active']);

        $invoicesOnly = collect($this->rows(['vat_bill' => 'tax_invoice']))->pluck('is_bill_active', 'bill_no')->all();
        $this->assertSame(['TI-1' => true, 'TI-5' => false, 'TI-9' => true], $invoicesOnly);
    }

    public function test_credit_note_without_matching_invoice_has_null_ref(): void
    {
        $this->invoice(['invoice_no' => 'TI-OTHER', 'policy_number' => 'P-OTHER']);
        $this->creditNote(['credit_note_no' => 'CN-1', 'policy_number' => 'P-1']);

        $this->assertNull(collect($this->rows())->firstWhere('bill_no', 'CN-1')['ref_bill_no']);
    }

    public function test_credit_note_print_fields(): void
    {
        $printed = $this->creditNote(['credit_note_no' => 'CN-1']);
        $this->creditNote(['credit_note_no' => 'CN-2']);
        DB::table('credit_note_print_histories')->insert([
            ['policy_id' => $printed, 'printed_by' => 2, 'printed_at' => '2026-08-07 12:00:00'],
            ['policy_id' => $printed, 'printed_by' => 1, 'printed_at' => '2026-08-07 11:00:00'],
        ]);

        $rows = collect($this->rows())->keyBy('bill_no');

        $this->assertTrue($rows['CN-1']['is_bill_printed']);
        $this->assertSame('2026-08-07 11:00:00', $rows['CN-1']['printed_time']);
        $this->assertSame('Asha', $rows['CN-1']['printed_by']);
        $this->assertFalse($rows['CN-2']['is_bill_printed']);
        $this->assertNull($rows['CN-2']['printed_time']);
        $this->assertNull($rows['CN-2']['printed_by']);
    }

    public function test_vat_bill_filter(): void
    {
        $this->creditNote(['credit_note_no' => 'CN-1', 'generated_at' => '2026-08-07 09:00:00']);
        $this->invoice(['invoice_no' => 'TI-1', 'created_at' => '2026-08-07 15:00:00']);
        $this->invoice(['invoice_no' => 'TI-0', 'created_at' => '2026-08-06 15:00:00']);

        $this->assertSame(['TI-0', 'TI-1'], $this->billNumbers(['vat_bill' => 'tax_invoice']));
        $this->assertSame(['CN-1'], $this->billNumbers(['vat_bill' => 'credit_note']));
        $this->assertSame(['TI-0', 'TI-1', 'CN-1'], $this->billNumbers(['vat_bill' => 'both']));
    }

    public function test_credit_note_filters(): void
    {
        $this->creditNote(['credit_note_no' => 'CN-FIRST', 'generated_at' => '2026-07-17 00:00:00']);
        $this->creditNote(['credit_note_no' => 'CN-LAST', 'generated_at' => '2026-07-25 23:59:59']);
        $this->creditNote(['credit_note_no' => 'CN-AFTER', 'generated_at' => '2026-07-26 00:00:00']);
        $this->creditNote(['credit_note_no' => 'CN-FY2', 'generated_at' => '2026-07-20 10:00:00', 'fiscal_year_id' => 2]);
        $this->creditNote(['credit_note_no' => 'CN-INWARD', 'generated_at' => '2026-07-20 10:00:00', 'document_type' => '56']);
        $this->creditNote(['credit_note_no' => 'CN-SITA', 'generated_at' => '2026-07-21 10:00:00', 'client_id' => 2, 'created_by' => 1]);

        $range = ['vat_bill' => 'credit_note', 'from' => '2026-07-17', 'to' => '2026-07-25'];
        $this->assertSame(['CN-FIRST', 'CN-SITA', 'CN-LAST'], $this->billNumbers($range));
        $this->assertSame(['CN-INWARD'], $this->billNumbers(['policy_type' => 'inward'] + $range));
        $this->assertSame(['CN-SITA'], $this->billNumbers(['person' => 'customer', 'person_search' => 'sita'] + $range));
        $this->assertSame(['CN-SITA'], $this->billNumbers(['person' => 'entered_by', 'person_search' => 'asha'] + $range));
    }

    public function test_credit_notes_respect_pinned_branch(): void
    {
        $this->creditNote(['credit_note_no' => 'CN-HO', 'branch_id' => 1]);
        $this->creditNote(['credit_note_no' => 'CN-PKR', 'branch_id' => 2]);
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('pinnedBranchId')->andReturn(2);
        $request = Request::create('/api/ird-sales-report', 'GET', ['fiscal_year_id' => 1, 'branch_id' => 1, 'vat_bill' => 'credit_note']);
        $request->setUserResolver(fn () => $user);

        $rows = app(IrdSalesReportController::class)->index($request, app(IrdSalesRegister::class))->getData(true)['rows'];

        $this->assertSame(['CN-PKR'], array_column($rows, 'bill_no'));
    }

    public function test_policy_without_credit_note_generated_at_is_excluded(): void
    {
        $this->creditNote(['credit_note_no' => 'CN-SAVED']);
        $this->creditNote(['credit_note_no' => 'CN-DRAFT', 'generated_at' => null]);
        $this->creditNote(['credit_note_no' => 'CN-DELETED', 'deleted_at' => '2026-08-08 10:00:00']);

        $this->assertSame(['CN-SAVED'], $this->billNumbers());
    }

    /** Creates a policy with its tax invoice; returns the policy id. */
    public function test_sales_book_maps_taxable_invoice(): void
    {
        $row = SalesBook::fromRegisterRow([
            'bill_no' => 'TI-9', 'customer_name' => 'Ram Bahadur', 'customer_pan' => '123456789', 'nep_bill_date' => '16/04/2083',
            'amount' => 1000.0, 'taxable_amount' => 1000.0, 'tax_amount' => 130.0, 'total_amount' => 1180.0,
        ]);

        $this->assertSame(array_values(array_diff(SalesBook::COLUMNS, ['sn'])), array_keys($row));
        $this->assertSame('16/04/2083', $row['date']);
        $this->assertSame('TI-9', $row['invoice_no']);
        $this->assertSame('Ram Bahadur', $row['buyer_name']);
        $this->assertSame('123456789', $row['buyer_pan']);
        $this->assertSame(0.0, $row['exempt_sales']);
        $this->assertSame(1000.0, $row['taxable_value']);
        $this->assertSame(130.0, $row['tax']);
        $this->assertSame(1130.0, $row['total_sales']);
        $this->assertSame(0.0, $row['export_value']);
        $this->assertNull($row['export_country']);
        $this->assertNull($row['export_declaration_no']);
        $this->assertNull($row['export_declaration_date']);
    }

    public function test_sales_book_maps_exempt_invoice(): void
    {
        $row = SalesBook::fromRegisterRow([
            'bill_no' => 'TI-0', 'customer_name' => 'Sita', 'customer_pan' => null, 'nep_bill_date' => '16/04/2083',
            'amount' => 500.0, 'taxable_amount' => 500.0, 'tax_amount' => 0.0, 'total_amount' => 550.0,
        ]);

        $this->assertSame(500.0, $row['exempt_sales']);
        $this->assertSame(0.0, $row['taxable_value']);
        $this->assertSame(0.0, $row['tax']);
        $this->assertSame(500.0, $row['total_sales']);
    }

    public function test_sales_book_credit_note_nets_invoice(): void
    {
        $this->invoice(['invoice_no' => 'TI-1', 'policy_number' => 'POL-X']);
        $this->creditNote(['credit_note_no' => 'CN-1', 'policy_number' => 'POL-X']);
        $book = app(SalesBook::class);

        $rows = $book->rows(['fiscal_year_id' => 1]);

        $this->assertSame([1, 2], $rows->pluck('sn')->all());
        $this->assertSame(SalesBook::COLUMNS, array_keys($rows[0]));
        $this->assertSame(['TI-1', 'CN-1'], $rows->pluck('invoice_no')->all());
        $this->assertSame(-1000.0, $rows[1]['taxable_value']);
        $this->assertSame(-130.0, $rows[1]['tax']);
        $totals = $book->totals($rows);
        $this->assertSame(['total_sales' => 0.0, 'exempt_sales' => 0.0, 'taxable_value' => 0.0, 'tax' => 0.0, 'export_value' => 0.0], $totals);
    }

    public function test_sales_book_splits_exempt_and_taxable_bills_in_one_month(): void
    {
        $this->invoice(['invoice_no' => 'TI-TAX']);
        $this->invoice([
            'invoice_no' => 'TI-EXEMPT', 'policy_number' => 'POL-EX', 'total_amount' => 550,
            'summary' => ['premium_total' => ['amount' => 500], 'vat' => ['amount' => 0], 'total' => ['amount' => 550]],
        ]);
        $this->creditNote([
            'credit_note_no' => 'CN-EXEMPT', 'policy_number' => 'POL-EX',
            'summary' => ['premium_total' => ['amount' => -200], 'vat' => ['amount' => 0], 'total' => ['amount' => -200]],
        ]);
        $book = app(SalesBook::class);

        $rows = $book->rows(['fiscal_year_id' => 1])->keyBy('invoice_no');
        $totals = $book->totals($rows->values());

        $this->assertSame([1000.0, 0.0, 130.0], [$rows['TI-TAX']['taxable_value'], $rows['TI-TAX']['exempt_sales'], $rows['TI-TAX']['tax']]);
        $this->assertSame([0.0, 500.0, 0.0], [$rows['TI-EXEMPT']['taxable_value'], $rows['TI-EXEMPT']['exempt_sales'], $rows['TI-EXEMPT']['tax']]);
        $this->assertSame([0.0, -200.0, -200.0], [$rows['CN-EXEMPT']['taxable_value'], $rows['CN-EXEMPT']['exempt_sales'], $rows['CN-EXEMPT']['total_sales']]);
        $this->assertSame(300.0, $totals['exempt_sales']);
        $this->assertSame(1430.0, $totals['total_sales']);
        $this->assertSame($totals['total_sales'], round($totals['exempt_sales'] + $totals['taxable_value'] + $totals['tax'] + $totals['export_value'], 2));
    }

    public function test_sales_book_includes_inward_and_customers_without_kyc(): void
    {
        $this->invoice(['invoice_no' => 'TI-UW']);
        $this->invoice(['invoice_no' => 'TI-IN', 'document_type' => '51', 'client_id' => 2]);

        $rows = app(SalesBook::class)->rows(['fiscal_year_id' => 1])->keyBy('invoice_no');

        $this->assertSame(['TI-IN', 'TI-UW'], $rows->keys()->sort()->values()->all());
        $this->assertSame('Sita Kumari', $rows['TI-IN']['buyer_name']);
        $this->assertNull($rows['TI-IN']['buyer_pan']);
    }

    public function test_sales_book_endpoint_returns_company_and_pins_branch(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('type')->nullable();
            $table->text('value_text')->nullable();
        });
        DB::table('site_settings')->insert([
            ['section' => 'company', 'key' => 'company_name', 'type' => 'text', 'value_text' => 'K Insurance Limited'],
            ['section' => 'company', 'key' => 'company_name_nepali', 'type' => 'text', 'value_text' => 'क इन्स्योरेन्स लिमिटेड'],
            ['section' => 'company', 'key' => 'company_pan_no', 'type' => 'text', 'value_text' => '600000000'],
        ]);
        $this->invoice(['invoice_no' => 'TI-HO', 'branch_id' => 1]);
        $this->invoice(['invoice_no' => 'TI-PKR', 'branch_id' => 2]);
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('pinnedBranchId')->andReturn(2);
        $call = function () use ($user) {
            $request = Request::create('/api/sales-book', 'GET', ['fiscal_year_id' => 1, 'branch_id' => 1]);
            $request->setUserResolver(fn () => $user);

            return app(SalesBookController::class)->index($request, app(SalesBook::class))->getData(true);
        };

        $data = $call();

        $this->assertSame(['TI-PKR'], array_column($data['rows'], 'invoice_no'));
        $this->assertSame(['name' => 'क इन्स्योरेन्स लिमिटेड', 'pan' => '600000000'], $data['company']);
        $this->assertEquals(1130.0, $data['totals']['total_sales']);

        DB::table('site_settings')->where('key', 'company_name_nepali')->delete();
        $this->assertSame('K Insurance Limited', $call()['company']['name']);
    }

    public function test_refund_and_cancellation_policies_have_no_invoice_rows(): void
    {
        $this->invoice(['invoice_no' => 'TI-FRESH']);
        $this->invoice(['invoice_no' => 'TI-REFUND', 'policy_type' => 'refund_policy']);
        $this->invoice(['invoice_no' => 'TI-CANCEL', 'policy_type' => 'cancellation_policy']);
        $this->invoice(['invoice_no' => 'TI-CANCEL-ENDORSE', 'endorsement_type' => 'cancellation_endorsement']);

        $this->assertSame(['TI-FRESH'], $this->billNumbers(['policy_type' => 'both', 'vat_bill' => 'tax_invoice']));
    }

    public function test_refund_and_cancellation_policies_get_no_tax_invoice(): void
    {
        foreach ([['refund_policy', null], ['cancellation_policy', null], ['endorsement', 'cancellation_endorsement']] as [$type, $endorsement]) {
            try {
                PremiumCollectionController::ensureTaxInvoice((object) ['id' => 1, 'policy_type' => $type, 'endorsement_type' => $endorsement]);
                $this->fail("{$type} got a tax invoice");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('policy', $e->errors());
            }
        }

        $this->assertSame(0, DB::table('tax_invoices')->count());
    }

    private function invoice(array $o = []): int
    {
        $o += [
            'invoice_no' => 'TI-'.(DB::table('tax_invoices')->count() + 1),
            'client_id' => 1,
            'branch_id' => 1,
            'fiscal_year_id' => 1,
            'document_type' => null,
            'policy_type' => null,
            'endorsement_type' => null,
            'summary' => ['premium_total' => ['amount' => 1000], 'vat' => ['amount' => 130], 'total' => ['amount' => 1130]],
            'policy_data' => [],
            'total_amount' => 1130,
            'created_at' => '2026-08-01 10:00:00',
            'created_by' => null,
            'policy_created_by' => null,
            'deleted_at' => null,
            'policy_number' => null,
        ];
        $o['policy_number'] ??= 'POL-'.$o['invoice_no'];
        $policyId = DB::table('policies')->insertGetId([
            'client_id' => $o['client_id'],
            'branch_id' => $o['branch_id'],
            'fiscal_year_id' => $o['fiscal_year_id'],
            'policy_number' => $o['policy_number'],
            'document_type' => $o['document_type'],
            'policy_type' => $o['policy_type'],
            'endorsement_type' => $o['endorsement_type'],
            'policy_summary' => $o['summary'] === null ? null : json_encode($o['summary']),
            'policy_data' => json_encode($o['policy_data']),
            'created_by' => $o['policy_created_by'],
            'deleted_at' => $o['deleted_at'],
        ]);
        DB::table('tax_invoices')->insert([
            'policy_id' => $policyId,
            'client_id' => $o['client_id'],
            'branch_id' => $o['branch_id'],
            'fiscal_year_id' => $o['fiscal_year_id'],
            'invoice_no' => $o['invoice_no'],
            'policy_no' => $o['policy_number'],
            'total_amount' => $o['total_amount'],
            'created_by' => $o['created_by'],
            'created_at' => $o['created_at'],
            'updated_at' => $o['created_at'],
        ]);

        return $policyId;
    }

    /** Creates a refund/cancellation policy with its saved credit note; returns the policy id. */
    private function creditNote(array $o = []): int
    {
        $o += [
            'credit_note_no' => 'CN-'.(DB::table('policy_documents')->count() + 1),
            'policy_number' => 'POL-X',
            'policy_type' => 'cancellation_policy',
            'client_id' => 1,
            'branch_id' => 1,
            'fiscal_year_id' => 1,
            'document_type' => null,
            'summary' => ['premium_total' => ['amount' => -1000], 'vat' => ['amount' => -130], 'total' => ['amount' => -1130]],
            'generated_at' => '2026-08-07 10:00:00',
            'created_by' => 2,
            'deleted_at' => null,
        ];
        $policyId = DB::table('policies')->insertGetId([
            'client_id' => $o['client_id'],
            'branch_id' => $o['branch_id'],
            'fiscal_year_id' => $o['fiscal_year_id'],
            'policy_number' => $o['policy_number'],
            'document_type' => $o['document_type'],
            'policy_type' => $o['policy_type'],
            'policy_summary' => json_encode($o['summary']),
            'policy_data' => '{}',
            'credit_note_generated_at' => $o['generated_at'],
            'deleted_at' => $o['deleted_at'],
        ]);
        DB::table('policy_documents')->insert([
            'policy_id' => $policyId,
            'policy_number' => $o['policy_number'],
            'document_no' => $o['credit_note_no'],
            'document_type' => 'credit_note',
            'created_by' => $o['created_by'],
        ]);

        return $policyId;
    }

    private function rows(array $filters = []): array
    {
        return app(IrdSalesRegister::class)->rows($filters + ['fiscal_year_id' => 1])->all();
    }

    private function billNumbers(array $filters = []): array
    {
        return array_column($this->rows($filters), 'bill_no');
    }
}
