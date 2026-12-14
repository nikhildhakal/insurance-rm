<?php

namespace Tests\Feature;

use App\Models\Account\AccountHeadMapping;
use App\Models\Account\AccountSubType;
use App\Models\Account\AccountType;
use App\Models\Account\ChartOfAccount;
use App\Models\Account\TransactionEntry;
use App\Models\Account\TransactionType;
use App\Models\FiscalYear;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\Support\AccountingTestDatabase;
use Tests\TestCase;

/** Agency commission payment: payable list, built from the posted premium vouchers. */
class CommissionPaymentTest extends TestCase
{
    use AccountingTestDatabase;

    private const URL = '/api/accounting/commission-payments';

    private int $chartId;

    private User $agent;

    private int $serial = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpAccountingDatabase();
        $this->createPolicyTables();
        (require database_path('migrations/2026_12_22_000001_create_commission_payment_tables.php'))->up();

        $asset = AccountType::create(['name' => 'Assets', 'slug' => 'assets', 'status' => true]);
        $sub = AccountSubType::create(['user_id' => $this->actor->id, 'account_type_id' => $asset->id, 'code' => 'X.10', 'name' => 'Commission']);
        $this->chartId = ChartOfAccount::create(['user_id' => $this->actor->id, 'account_sub_type_id' => $sub->id, 'code' => 'X10.01', 'account_name' => 'Commission', 'budget_code' => 'N/A'])->id;
        $this->agent = $this->user('Agent One', '213');
        FiscalYear::create(['fiscal_year' => '2026/27', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
            'year_of_operation' => '1', 'report_year' => '2026', 'is_default' => true]);
        DB::table('branches')->insert([['id' => 1, 'branch_name_english' => 'Head Office'], ['id' => 2, 'branch_name_english' => 'Pokhara']]);
    }

    private function createPolicyTables(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->unsignedBigInteger('branch_id')->nullable());
        Schema::table('user_profiles', fn (Blueprint $t) => $t->string('code')->nullable());
        Schema::create('policies', function (Blueprint $t) {
            $t->id();
            foreach (['client_id', 'branch_id', 'fiscal_year_id'] as $column) {
                $t->unsignedBigInteger($column)->nullable();
            }
            foreach (['policy_number', 'document_no', 'endorsement_no', 'policy_type', 'endorsement_type'] as $column) {
                $t->string($column)->nullable();
            }
            $t->unsignedBigInteger('department_id')->nullable();
            $t->text('policy_data')->nullable();
            $t->text('policy_summary')->nullable();
            $t->date('issue_date_ad')->nullable();
            foreach (['approved_at', 'credit_note_generated_at', 'deleted_at'] as $column) {
                $t->timestamp($column)->nullable();
            }
        });
        Schema::create('departments', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->timestamps();
        });
        Schema::create('tax_invoices', function (Blueprint $t) {
            $t->id();
            foreach (['policy_id', 'branch_id', 'fiscal_year_id'] as $column) {
                $t->unsignedBigInteger($column)->nullable();
            }
            $t->string('invoice_no');
            $t->timestamps();
        });
        Schema::create('premium_collections', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tax_invoice_id');
            $t->string('receipt_no');
            $t->date('collection_date');
            $t->string('payment_mode', 30);
        });
        Schema::create('policy_documents', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('policy_id');
            $t->string('document_type');
            $t->string('document_no');
        });
        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->string('branch_name_english')->nullable();
            $t->string('branch_code')->nullable();
            $t->boolean('disabled')->default(false);
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('numbering_settings', function (Blueprint $t) {
            $t->id();
            $t->string('type');
            $t->text('components')->nullable();
            $t->text('codes')->nullable();
            $t->string('separator')->default('/');
            $t->unsignedInteger('sequence_length')->default(6);
            $t->timestamps();
        });
        Schema::create('numbering_sequences', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->unsignedBigInteger('current_value');
            $t->timestamps();
        });
    }

    private function user(string $name, ?string $code = null): User
    {
        return User::create(['name' => $name, 'email' => str_replace(' ', '.', strtolower($name)).'@example.test', 'password' => 'test-password', 'code' => $code]);
    }

    /**
     * A collected, approved policy with its premium voucher (950 commission, 190 TDS, 760 net).
     * Options: agent (User|null), insured, officer, branch, invoice_date, receipt_date (null = not
     * collected), refund.
     */
    private function commissionPolicy(array $options = []): int
    {
        $options += ['agent' => $this->agent, 'insured' => 'Ram Bahadur', 'officer' => null, 'branch' => 1,
            'invoice_date' => '2026-06-01', 'receipt_date' => '2026-06-02', 'refund' => false, 'commission' => 950, 'tds' => 190];
        $n = ++$this->serial;
        $refund = $options['refund'];

        $clientId = DB::table('clients')->insertGetId(['c_name' => $options['insured']]);
        $policyId = DB::table('policies')->insertGetId([
            'client_id' => $clientId, 'branch_id' => $options['branch'], 'fiscal_year_id' => 1,
            'policy_number' => "POL-$n", 'document_no' => "DOC-$n",
            'policy_type' => $refund ? 'refund_policy' : 'fresh_policy',
            'policy_data' => json_encode(['development_officer' => $options['officer'], 'bank_finance' => 'Everest Bank']),
            'policy_summary' => json_encode(['premium_total' => ['amount' => 9500], 'total' => ['amount' => 9500]]),
            'issue_date_ad' => $options['invoice_date'],
            'credit_note_generated_at' => $refund ? $options['invoice_date'].' 10:00:00' : null,
        ]);

        if ($refund) {
            DB::table('policy_documents')->insert(['policy_id' => $policyId, 'document_type' => 'credit_note', 'document_no' => "CN-$n"]);
        } else {
            $invoiceId = DB::table('tax_invoices')->insertGetId(['policy_id' => $policyId, 'branch_id' => $options['branch'],
                'fiscal_year_id' => 1, 'invoice_no' => "TI-$n", 'created_at' => $options['invoice_date'].' 10:00:00']);
            if ($options['receipt_date']) {
                DB::table('premium_collections')->insert(['tax_invoice_id' => $invoiceId, 'receipt_no' => "PPR-$n",
                    'collection_date' => $options['receipt_date'], 'payment_mode' => 'Cash']);
            }
        }

        $entry = TransactionEntry::create([
            'user_id' => $this->actor->id, 'policy_id' => $policyId,
            'transaction_type_id' => TransactionType::idForSlug(TransactionType::PREMIUM_VOUCHER),
            'voucher_no' => "PR-20260601-000$n", 'transaction_date' => $options['invoice_date'],
        ]);
        $labels = AccountHeadMapping::COMPONENTS[AccountHeadMapping::VOUCHER_PREMIUM];
        ['commission' => $commission, 'tds' => $tds] = $options;
        $lines = ['agency_commission' => [$commission, 0], 'tds_on_commission' => [0, $tds], 'agent_payable' => [0, $commission - $tds]];
        foreach ($options['agent'] ? $lines : [] as $component => [$debit, $credit]) {
            $entry->transactions()->create([
                'chart_of_account_id' => $this->chartId,
                'general_ledger' => $labels[$component]['label'],
                'debit_amount' => $refund ? $credit : $debit,
                'credit_amount' => $refund ? $debit : $credit,
                'party_type' => $component === 'agent_payable' ? User::class : null,
                'party_id' => $component === 'agent_payable' ? $options['agent']->id : null,
            ]);
        }

        return $policyId;
    }

    /** @return list<int> */
    private function payableIds(array $query = []): array
    {
        return $this->getJson(self::URL.'/payable?'.http_build_query($query))->assertOk()->json('data.*.policy_id') ?? [];
    }

    public function test_lists_collected_unpaid_commission_from_the_premium_voucher(): void
    {
        $id = $this->commissionPolicy();

        $row = $this->getJson(self::URL.'/payable')->assertOk()->json('data.0');

        $this->assertSame([$id, '213', 950.0, 190.0, 760.0],
            [$row['policy_id'], $row['agent_code'], (float) $row['commission'], (float) $row['tds'], (float) $row['net']]);
        $this->assertSame(['Agent One', 'Ram Bahadur', 'Everest Bank', 'DOC-1', 'TI-1', '2026-06-01', 'PPR-1', '2026-06-02', 'Cash', 9500.0, 9500.0],
            [$row['agent_name'], $row['insured_name'], $row['bank_finance'], $row['document_no'], $row['vat_bill_no'], $row['vat_date'],
                $row['receipt_no'], $row['receipt_date'], $row['payment_type'], (float) $row['actual_premium'], (float) $row['premium']]);
    }

    public function test_uncollected_premium_is_not_listed(): void
    {
        $this->commissionPolicy(['receipt_date' => null]);

        $this->assertSame([], $this->payableIds());
    }

    public function test_direct_business_and_deleted_vouchers_are_not_listed(): void
    {
        $this->commissionPolicy(['agent' => null]);
        $deleted = $this->commissionPolicy();
        TransactionEntry::where('policy_id', $deleted)->firstOrFail()->delete();

        $this->assertSame([], $this->payableIds());
    }

    public function test_already_paid_policies_are_not_listed(): void
    {
        $id = $this->commissionPolicy();
        $paymentId = DB::table('commission_payments')->insertGetId(['voucher_no' => 'CMV/000001', 'agent_id' => $this->agent->id,
            'payment_date' => '2026-06-10', 'total_commission' => 950, 'total_tds' => 190, 'total_net' => 760, 'created_by' => $this->actor->id]);
        DB::table('commission_payment_items')->insert(['commission_payment_id' => $paymentId, 'policy_id' => $id,
            'actual_premium' => 9500, 'premium' => 9500, 'commission' => 950, 'tds' => 190, 'net' => 760]);

        $this->assertSame([], $this->payableIds());
    }

    public function test_refund_is_listed_negative_regardless_of_dates(): void
    {
        $id = $this->commissionPolicy(['refund' => true]);

        $row = $this->getJson(self::URL.'/payable?date_from=2026-07-01&date_to=2026-07-31')->assertOk()->json('data.0');

        $this->assertSame([$id, -950.0, -190.0, -760.0, -9500.0, true, 'CN-1', null],
            [$row['policy_id'], (float) $row['commission'], (float) $row['tds'], (float) $row['net'],
                (float) $row['premium'], $row['is_refund'], $row['vat_bill_no'], $row['receipt_no']]);
    }

    public function test_filters_by_agent_field_officer_and_date_basis(): void
    {
        $other = $this->user('Agent Two', '214');
        $officer = $this->user('Officer One');
        $first = $this->commissionPolicy(['officer' => (string) $officer->id]);
        $second = $this->commissionPolicy(['agent' => $other, 'branch' => 2, 'invoice_date' => '2026-07-01', 'receipt_date' => '2026-08-01']);

        $this->assertSame([$second], $this->payableIds(['agent_id' => $other->id]));
        $this->assertSame([$first], $this->payableIds(['field_officer_id' => $officer->id]));
        $this->assertSame([$second], $this->payableIds(['branch_id' => 2]));
        $this->assertSame([$second], $this->payableIds(['date_from' => '2026-07-01', 'date_to' => '2026-07-31']));
        $this->assertSame([], $this->payableIds(['date_basis' => 'receipt_date', 'date_from' => '2026-07-01', 'date_to' => '2026-07-31']));
        $this->assertSame([$second], $this->payableIds(['date_basis' => 'receipt_date', 'date_from' => '2026-08-01', 'date_to' => '2026-08-31']));
        $this->assertSame([], $this->payableIds(['fiscal_year_id' => 99]));
    }

    public function test_orders_by_insured_name(): void
    {
        $sita = $this->commissionPolicy(['insured' => 'Sita']);
        $anil = $this->commissionPolicy(['insured' => 'Anil']);

        $this->assertSame([$sita, $anil], $this->payableIds());
        $this->assertSame([$anil, $sita], $this->payableIds(['order_by' => 'insured_name']));
    }

    public function test_pinned_branch_user_sees_only_own_branch(): void
    {
        $own = $this->commissionPolicy(['branch' => 1]);
        $this->commissionPolicy(['branch' => 2]);
        $this->actor->forceFill(['branch_id' => 1])->save();

        $this->assertSame([$own], $this->payableIds());
        $this->assertSame([$own], $this->payableIds(['branch_id' => 2]));
    }

    public function test_options_list_agents_officers_and_vouchers(): void
    {
        $officer = $this->user('Officer One');
        $this->commissionPolicy(['officer' => $officer->id]);

        $options = $this->getJson(self::URL.'/options')->assertOk()->json();

        $this->assertSame([['id' => $this->agent->id, 'name' => 'Agent One']], $options['agents']);
        $this->assertSame([['id' => $officer->id, 'name' => 'Officer One']], $options['field_officers']);
        $this->assertSame(['Head Office', 'Pokhara'], array_column($options['branches'], 'name'));
        $this->assertSame('2026/27', $options['fiscal_years'][0]['fiscal_year']);
        $this->assertSame([], $options['voucher_numbers']);
        $this->assertNull($options['pinned_branch_id']);
    }

    private function pay(array $policyIds): TestResponse
    {
        return $this->postJson(self::URL, ['policy_ids' => $policyIds, 'payment_date' => '2026-06-10']);
    }

    private function assertRefused(TestResponse $response, string $message, int $payments = 0): void
    {
        $response->assertStatus(422)->assertJsonPath('errors.policy_ids.0', $message);
        $this->assertDatabaseCount('commission_payments', $payments);
    }

    public function test_one_voucher_pays_several_policies_and_posts_nothing(): void
    {
        $ids = [$this->commissionPolicy(), $this->commissionPolicy()];
        $entries = TransactionEntry::count();

        $this->pay($ids)->assertCreated()
            ->assertJsonPath('voucher_no', 'CMV/000001/2026/27')
            ->assertJsonPath('total_commission', '1900.00')
            ->assertJsonPath('total_tds', '380.00')
            ->assertJsonPath('total_net', '1520.00');

        $this->assertDatabaseHas('commission_payments', ['agent_id' => $this->agent->id, 'branch_id' => 1, 'fiscal_year_id' => 1, 'created_by' => $this->actor->id]);
        $this->assertDatabaseCount('commission_payment_items', 2);
        $this->assertSame($entries, TransactionEntry::count());
        $this->assertSame([], $this->payableIds());
    }

    public function test_a_policy_cannot_be_paid_twice(): void
    {
        $id = $this->commissionPolicy();
        $this->pay([$id])->assertCreated();

        $this->assertRefused($this->pay([$id]), 'Some selected policies are no longer payable. Reload the list.', 1);
    }

    public function test_one_voucher_is_for_one_agent(): void
    {
        $ids = [$this->commissionPolicy(), $this->commissionPolicy(['agent' => $this->user('Agent Two', '214')])];

        $this->assertRefused($this->pay($ids), 'Select policies of one agent only.');
    }

    public function test_outstanding_refunds_must_be_included(): void
    {
        $id = $this->commissionPolicy();
        $this->commissionPolicy(['refund' => true, 'commission' => 95, 'tds' => 19]);

        $this->assertRefused($this->pay([$id]), "Include the agent's outstanding refunds: DOC-2.");
    }

    public function test_refund_is_netted(): void
    {
        $ids = [$this->commissionPolicy(), $this->commissionPolicy(['refund' => true, 'commission' => 95, 'tds' => 19])];

        $this->pay($ids)->assertCreated()->assertJsonPath('total_net', '684.00');
    }

    public function test_net_must_be_positive(): void
    {
        $ids = [$this->commissionPolicy(), $this->commissionPolicy(['refund' => true])];

        $this->assertRefused($this->pay($ids), 'The net payable must be above zero.');
    }

    public function test_pinned_branch_user_cannot_pay_another_branch(): void
    {
        $id = $this->commissionPolicy(['branch' => 2]);
        $this->actor->forceFill(['branch_id' => 1])->save();

        $this->assertRefused($this->pay([$id]), 'Some selected policies are no longer payable. Reload the list.');
    }

    public function test_saving_needs_create_accounting(): void
    {
        $id = $this->commissionPolicy();
        $this->actor->revokePermissionTo('create accounting');

        $this->pay([$id])->assertForbidden();
        $this->assertDatabaseCount('commission_payments', 0);
    }

    private function statement(array $query = []): TestResponse
    {
        return $this->getJson(self::URL.'?'.http_build_query($query))->assertOk();
    }

    public function test_statement_lists_paid_policies_with_totals(): void
    {
        $ids = [$this->commissionPolicy(), $this->commissionPolicy()];
        $this->commissionPolicy(); // unpaid: not on the statement
        $voucherNo = $this->pay($ids)->json('voucher_no');

        $response = $this->statement();

        $this->assertSame($ids, $response->json('data.*.policy_id'));
        $this->assertSame([$voucherNo, $voucherNo], $response->json('data.*.voucher_no'));
        $row = $response->json('data.0');
        $this->assertSame(['2026-06-10', '213', 'Agent One', 'TI-1', 'PPR-1', 'Cash', 'Ram Bahadur', 'Everest Bank', 9500.0, 950.0, 190.0, 760.0],
            [$row['payment_date'], $row['agent_code'], $row['agent_name'], $row['vat_bill_no'], $row['receipt_no'], $row['payment_type'],
                $row['insured_name'], $row['bank_finance'], (float) $row['premium'], (float) $row['commission'], (float) $row['tds'], (float) $row['net']]);
        $this->assertEquals(['premium' => 19000, 'commission' => 1900, 'tds' => 380, 'net' => 1520], $response->json('totals'));
    }

    public function test_statement_rows_carry_their_class(): void
    {
        $id = $this->commissionPolicy();
        DB::table('departments')->insert(['id' => 1, 'name' => 'Fire', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('policies')->where('id', $id)->update(['department_id' => 1]);
        $this->pay([$id]);

        $this->assertSame(['Fire'], $this->statement()->json('data.*.class_name'));
    }

    public function test_statement_filters_by_voucher_number(): void
    {
        $other = $this->user('Agent Two', '214');
        $first = $this->commissionPolicy();
        $second = $this->commissionPolicy(['agent' => $other]);
        $firstVoucher = $this->pay([$first])->json('voucher_no');
        $this->pay([$second])->assertCreated();

        $this->assertSame([$first], $this->statement(['voucher_no' => $firstVoucher])->json('data.*.policy_id'));
        $this->assertSame([$second], $this->statement(['agent_id' => $other->id])->json('data.*.policy_id'));
    }

    public function test_statement_applies_dates_to_refunds_too(): void
    {
        $this->pay([$this->commissionPolicy(), $this->commissionPolicy(['refund' => true, 'commission' => 95, 'tds' => 19])])->assertCreated();

        $this->assertSame([], $this->statement(['date_from' => '2026-07-01', 'date_to' => '2026-07-31'])->json('data'));
    }

    public function test_summary_is_one_row_per_voucher(): void
    {
        $voucherNo = $this->pay([$this->commissionPolicy(), $this->commissionPolicy()])->json('voucher_no');

        $response = $this->statement(['summary' => 1]);

        $this->assertCount(1, $response->json('data'));
        $this->assertEquals(['voucher_no' => $voucherNo, 'payment_date' => '2026-06-10', 'agent_code' => '213', 'agent_name' => 'Agent One',
            'policy_count' => 2, 'premium' => 19000, 'commission' => 1900, 'tds' => 380, 'net' => 1520], $response->json('data.0'));
        $this->assertEquals(1520, $response->json('totals.net'));
    }

    public function test_statement_keeps_amounts_if_the_ledger_changes(): void
    {
        $id = $this->commissionPolicy();
        $this->pay([$id])->assertCreated();
        TransactionEntry::where('policy_id', $id)->firstOrFail()->delete();

        $this->assertEquals(760, $this->statement()->json('data.0.net'));
    }

    public function test_pinned_branch_user_statement_shows_only_own_branch(): void
    {
        $own = $this->commissionPolicy();
        $this->pay([$own, $this->commissionPolicy(['branch' => 2])])->assertCreated();
        $this->actor->forceFill(['branch_id' => 1])->save();

        $this->assertSame([$own], $this->statement(['branch_id' => 2])->json('data.*.policy_id'));
    }

    public function test_picking_a_voucher_shows_all_of_it_whatever_the_period(): void
    {
        $ids = [$this->commissionPolicy(), $this->commissionPolicy(['invoice_date' => '2026-07-01', 'receipt_date' => '2026-07-02'])];
        $voucherNo = $this->pay($ids)->json('voucher_no');

        $response = $this->statement(['voucher_no' => $voucherNo, 'fiscal_year_id' => 99, 'date_from' => '2026-07-01', 'date_to' => '2026-07-31']);

        $this->assertSame($ids, $response->json('data.*.policy_id'));
        $this->assertEquals(1520, $response->json('totals.net'));
    }

    public function test_payment_date_must_fall_in_a_fiscal_year(): void
    {
        $id = $this->commissionPolicy();

        $this->postJson(self::URL, ['policy_ids' => [$id], 'payment_date' => '2062-06-10'])
            ->assertStatus(422)
            ->assertJsonPath('errors.payment_date.0', 'No fiscal year covers 2062-06-10. Add it under Fiscal Years first.');
        $this->assertDatabaseCount('commission_payments', 0);
    }

    public function test_options_list_every_agent_even_without_commission(): void
    {
        $idle = $this->user('Bina Agent', '300');
        $gone = $this->user('Gone Agent', '301');
        $this->user('Plain Staff');
        $roleId = DB::table('roles')->insertGetId(['name' => 'agent', 'guard_name' => 'sanctum']);
        foreach ([$idle, $gone] as $user) {
            DB::table('model_has_roles')->insert(['role_id' => $roleId, 'model_type' => User::class, 'model_id' => $user->id]);
        }
        $gone->delete();
        $this->commissionPolicy(); // Agent One: has commission but no longer has the role

        $this->assertSame(['Agent One', 'Bina Agent'], $this->getJson(self::URL.'/options')->json('agents.*.name'));
    }
}
