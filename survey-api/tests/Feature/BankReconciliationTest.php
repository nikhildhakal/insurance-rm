<?php

namespace Tests\Feature;

use App\Models\Account\AccountSubType;
use App\Models\Account\AccountType;
use App\Models\Account\BankAccount;
use App\Models\Account\BankStatement;
use App\Models\Account\ChartOfAccount;
use App\Models\Account\Transaction;
use App\Models\Account\TransactionEntry;
use App\Models\Account\TransactionType;
use App\Models\Account\Vendor;
use App\Models\FiscalYear;
use App\Models\User;
use App\Services\Accounting\BankReconciliationService;
use App\Services\Accounting\BankStatementImport;
use App\Services\Accounting\Money;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class BankReconciliationTest extends TestCase
{
    private User $actor;

    private BankAccount $bankAccount;

    private ChartOfAccount $counterpart;

    private Vendor $vendor;

    private TransactionType $type;

    protected function setUp(): void
    {
        parent::setUp();
        // This suite never connects to the developer database from phpunit.xml.
        config(['database.default' => 'reconciliation_test', 'database.connections.reconciliation_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ], 'cache.default' => 'array']);
        DB::purge('reconciliation_test');
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->timestamps();
            $t->softDeletes();
        });
        // User eager-loads its profiles; empty tables are enough here.
        foreach (['user_profiles', 'surveyor_profiles'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('user_id');
                $t->timestamps();
            });
        }
        $migrations = [
            '2026_05_17_060209_create_permission_tables.php',
            '2026_08_18_103956_create_account_types_table.php',
            '2026_08_18_105137_create_account_sub_types_table.php',
            '2026_08_18_114406_create_chart_of_accounts_table.php',
            // Saving a ledger group looks up the groups under it.
            '2026_12_22_000002_add_hierarchy_to_account_groups.php',
            '2026_08_19_062647_create_transaction_types_table.php',
            '2026_08_19_063852_create_vendors_table.php',
            '2026_08_19_064340_create_transaction_entries_table.php',
            '2026_08_19_065627_create_transactions_table.php',
            '2026_09_21_070132_create_banks_table.php',
            '2026_09_30_100000_add_nepali_fields_to_banks_table.php',
            '2026_10_04_010000_create_bank_accounts_table.php',
            '2026_10_04_020000_create_bank_statements_table.php',
            '2026_10_04_030000_create_bank_statement_lines_table.php',
            '2026_10_04_040000_create_bank_reconciliation_match_tables.php',
            '2026_10_04_050000_create_bank_reconciliation_audit_tables.php',
            '2026_10_04_060000_change_transaction_amount_columns_to_decimal.php',
            '2026_10_05_010000_preserve_reconciled_transaction_history.php',
            '2026_10_05_020000_create_accounting_voucher_sequences_table.php',
            '2026_11_15_000001_drop_banks_table.php',
            '2026_11_16_000001_remove_bank_institution_from_accounting_bank_accounts.php',
            '2026_11_18_000001_add_bank_name_to_bank_accounts.php',
            '2026_12_11_000006_add_prefix_to_accounting_voucher_sequences.php',
            '2026_10_07_040000_create_fiscal_years_table.php',
            '2026_12_11_000005_seed_policy_voucher_transaction_types.php',
            '2026_12_21_000004_add_description_and_cheque_number_to_transactions.php',
            // Deleting a chart of account checks voucher head mappings.
            '2026_12_11_000004_create_account_head_mappings_table.php',
        ];
        foreach ($migrations as $file) {
            (require database_path('migrations/'.$file))->up();
        }
        $this->assertFalse(Schema::hasColumn('bank_accounts', 'bank_id'));
        // The policy / client / fiscal year / source migrations use MySQL-only joins; add their columns directly.
        Schema::table('transaction_entries', function (Blueprint $t) {
            foreach (['policy_id', 'client_id', 'fiscal_year_id', 'source_id'] as $column) {
                $t->unsignedBigInteger($column)->nullable();
            }
            $t->string('source_type', 40)->nullable();
            // Made nullable by 2026_12_11_000001 (policy vouchers have no payee).
            $t->unsignedBigInteger('vendor_id')->nullable()->change();
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actor = User::create(['name' => 'Accountant', 'email' => 'accountant@example.test', 'password' => 'test-password']);
        foreach (['view bank reconciliation', 'manage bank reconciliation', 'close bank reconciliation', 'view accounting', 'create accounting', 'edit accounting', 'delete accounting'] as $name) {
            $this->actor->givePermissionTo(Permission::create(['name' => $name, 'guard_name' => 'sanctum']));
        }
        Sanctum::actingAs($this->actor);
        $asset = AccountType::create(['name' => 'Assets', 'slug' => 'assets', 'status' => true]);
        $sub = AccountSubType::create(['user_id' => $this->actor->id, 'account_type_id' => $asset->id, 'code' => 'arbitrary', 'name' => 'Dynamically named category']);
        $coa = ChartOfAccount::create(['user_id' => $this->actor->id, 'account_sub_type_id' => $sub->id, 'code' => 'bank-x', 'account_name' => 'Operating funds', 'budget_code' => 'N/A']);
        $this->counterpart = ChartOfAccount::create(['user_id' => $this->actor->id, 'account_sub_type_id' => $sub->id, 'code' => 'other-x', 'account_name' => 'Counterpart', 'budget_code' => 'N/A']);
        $this->bankAccount = BankAccount::create(['chart_of_account_id' => $coa->id, 'nickname' => 'Operating account', 'account_number' => '001', 'currency' => 'NPR', 'reconciliation_start_date' => '2026-01-01', 'opening_balance' => '0.00', 'is_active' => true]);
        $this->vendor = Vendor::create(['user_id' => $this->actor->id, 'vendor_id' => 'V1', 'name' => 'Vendor']);
        // Staff vouchers must use a fixed manual type (TransactionEntryController::manualType).
        $this->type = TransactionType::where('slug', TransactionType::JOURNAL_VOUCHER)->firstOrFail();
        // Vouchers are filed under the fiscal year their date falls in.
        FiscalYear::create(['fiscal_year' => '2026/27', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
            'year_of_operation' => '1', 'report_year' => '2026', 'is_default' => true]);
        Storage::fake('local');
    }

    private function statement(string $closing = '100.00'): BankStatement
    {
        $response = $this->postJson('/api/accounting/bank-statements', ['bank_account_id' => $this->bankAccount->id,
            'period_start' => '2026-01-01', 'period_end' => '2026-01-31', 'opening_balance' => '0.00', 'closing_balance' => $closing]);
        $response->assertCreated();

        return BankStatement::findOrFail($response->json('id'));
    }

    private function line(BankStatement $statement, string $amount = '100.00', string $date = '2026-01-10'): int
    {
        return $this->postJson('/api/accounting/bank-statements/'.$statement->id.'/lines', ['transaction_date' => $date,
            'description' => 'Deposit or payment', 'reference' => 'REF-01', 'amount' => $amount])->assertCreated()->json('id');
    }

    private function voucher(string $amount = '100.00', string $date = '2026-01-10'): TransactionEntry
    {
        $positive = Money::value($amount)->isPositive();
        $absolute = (string) Money::value($amount)->abs();
        $response = $this->postJson('/api/transaction-entries', ['vendor_id' => $this->vendor->id,
            'transaction_type_id' => $this->type->id, 'transaction_date' => $date, 'transactions' => [
                ['chart_of_account_id' => $this->bankAccount->chart_of_account_id, 'general_ledger' => 'REF-01', 'debit_amount' => $positive ? $absolute : null, 'credit_amount' => $positive ? null : $absolute],
                ['chart_of_account_id' => $this->counterpart->id, 'debit_amount' => $positive ? null : $absolute, 'credit_amount' => $positive ? $absolute : null],
            ]]);
        $response->assertCreated();

        return TransactionEntry::findOrFail($response->json('id'));
    }

    public function test_voucher_list_filters_by_type_date_and_entry(): void
    {
        // This suite's migrations predate these columns.
        Schema::table('transaction_entries', function (Blueprint $t) {
            foreach (['policy_id', 'client_id', 'fiscal_year_id', 'source_id'] as $column) {
                if (!Schema::hasColumn('transaction_entries', $column)) {
                    $t->unsignedBigInteger($column)->nullable();
                }
            }
            if (!Schema::hasColumn('transaction_entries', 'source_type')) {
                $t->string('source_type')->nullable();
            }
        });
        $journal = TransactionType::where('slug', TransactionType::JOURNAL_VOUCHER)->firstOrFail();
        $payment = TransactionType::where('slug', TransactionType::PAYMENT_VOUCHER)->firstOrFail();
        $premium = TransactionType::where('slug', TransactionType::PREMIUM_VOUCHER)->firstOrFail();
        $entry = fn (TransactionType $type, string $date, array $extra = []) => TransactionEntry::create($extra + [
            'user_id' => $this->actor->id, 'vendor_id' => $this->vendor->id, 'transaction_type_id' => $type->id, 'voucher_no' => $type->slug.'-'.$date, 'transaction_date' => $date,
        ]);
        $january = $entry($journal, '2026-01-10');
        $february = $entry($payment, '2026-02-10');
        $deposit = $entry($journal, '2026-03-10', ['source_type' => 'deposit', 'source_id' => 1]);
        $premiumVoucher = $entry($premium, '2026-03-11');

        $ids = fn (array $filters) => TransactionEntry::query()->listFilters($filters)
            ->orderBy('id')->pluck('id')->all();

        $this->assertSame([$february->id], $ids(['transaction_type_id' => $payment->id]));
        $this->assertSame([$january->id, $february->id], $ids(['date_from' => '2026-01-01', 'date_to' => '2026-02-28']));
        $this->assertSame([$deposit->id, $premiumVoucher->id], $ids(['entry' => 'auto']));
        $this->assertSame([$january->id, $february->id], $ids(['entry' => 'manual']));
    }

    public function test_group_match_close_and_carry_forward_snapshot(): void
    {
        $s = $this->statement();
        $line = $this->line($s);
        $a = $this->voucher('40.00');
        $b = $this->voucher('60.00');
        $outstanding = $this->voucher('-20.00');
        $path = '/api/accounting/bank-statements/'.$s->id;
        $this->postJson($path.'/matches', ['statement_line_ids' => [$line], 'transaction_ids' => [$a->transactions->first()->id, $b->transactions->first()->id]])->assertCreated();
        $this->postJson($path.'/close')->assertOk()->assertJsonPath('outstanding_total_at_close', '-20.00')->assertJsonPath('book_balance_at_close', '80.00');
        $this->deleteJson('/api/transaction-entries/'.$a->id)->assertUnprocessable();
        $this->deleteJson('/api/transaction-entries/'.$outstanding->id)->assertUnprocessable();
        $next = $this->postJson('/api/accounting/bank-statements', ['bank_account_id' => $this->bankAccount->id,
            'period_start' => '2026-02-01', 'period_end' => '2026-02-28', 'opening_balance' => '100.00', 'closing_balance' => '80.00'])->assertCreated()->json('id');
        $line2 = $this->line(BankStatement::find($next), '-20.00', '2026-02-02');
        $this->postJson('/api/accounting/bank-statements/'.$next.'/matches', ['statement_line_ids' => [$line2], 'transaction_ids' => [$outstanding->transactions->first()->id]])->assertCreated();
        $this->postJson('/api/accounting/bank-statements/'.$next.'/close')->assertOk();
        $this->getJson($path)->assertOk()->assertJsonPath('summary.outstanding_total', '-20.00')->assertJsonCount(1, 'summary.outstanding');
        $this->postJson($path.'/reopen', ['reason' => 'Correction'])->assertUnprocessable();
    }

    public function test_reopen_unmatch_and_edit_preserves_history(): void
    {
        $s = $this->statement();
        $line = $this->line($s);
        $entry = $this->voucher();
        $path = '/api/accounting/bank-statements/'.$s->id;
        $group = $this->postJson($path.'/matches', ['statement_line_ids' => [$line], 'transaction_ids' => [$entry->transactions->first()->id]])->assertCreated()->json('id');
        $this->postJson($path.'/close')->assertOk();
        $this->postJson($path.'/matches/'.$group.'/void', ['reason' => 'Correction'])->assertUnprocessable();
        $this->postJson($path.'/reopen', ['reason' => 'Correction'])->assertOk();
        $this->postJson($path.'/matches/'.$group.'/void', ['reason' => 'Correction'])->assertOk();
        $this->deleteJson('/api/transaction-entries/'.$entry->id)->assertNoContent();
        $this->assertDatabaseHas('bank_reconciliation_match_groups', ['id' => $group, 'status' => 'voided']);
        $this->assertSame(2, Transaction::onlyTrashed()->count());
        $this->getJson($path)->assertOk();
    }

    public function test_discard_archives_voided_matches_and_preserves_mapping_lock(): void
    {
        $statement = $this->statement();
        $line = $this->line($statement);
        $entry = $this->voucher();
        $path = '/api/accounting/bank-statements/'.$statement->id;
        $group = $this->postJson($path.'/matches', [
            'statement_line_ids' => [$line], 'transaction_ids' => [$entry->transactions->first()->id],
        ])->assertCreated()->json('id');
        $this->deleteJson($path)->assertUnprocessable();
        $this->postJson($path.'/matches/'.$group.'/void', ['reason' => 'Replace incorrect statement'])->assertOk();
        $this->deleteJson($path)->assertNoContent();
        $this->assertDatabaseMissing('bank_statements', ['id' => $statement->id]);
        $event = $this->bankAccount->events()->where('event_type', 'draft_discarded')->firstOrFail();
        $this->assertSame($line, $event->payload['lines'][0]['id']);
        $this->assertSame($group, $event->payload['matches'][0]['id']);
        $this->assertNull($event->bank_statement_id);
        $this->getJson('/api/accounting/bank-accounts')->assertOk()->assertJsonPath('0.mapping_locked', true);
        $data = $this->bankAccount->only(['chart_of_account_id', 'nickname', 'account_number', 'currency', 'opening_balance', 'is_active']);
        $data['reconciliation_start_date'] = '2026-01-01';
        $data['account_number'] = 'CHANGED';
        $this->putJson('/api/accounting/bank-accounts/'.$this->bankAccount->id, $data)->assertUnprocessable();
        $this->statement(); // A replacement draft may use the discarded period.
    }

    public function test_wrong_sign_duplicate_and_future_matches_rejected(): void
    {
        $s = $this->statement();
        $line = $this->line($s);
        $negative = $this->voucher('-100.00');
        $future = $this->voucher('100.00', '2026-02-01');
        $positive = $this->voucher();
        $path = '/api/accounting/bank-statements/'.$s->id.'/matches';
        foreach ([$negative, $future] as $bad) {
            $this->postJson($path, ['statement_line_ids' => [$line], 'transaction_ids' => [$bad->transactions->first()->id]])->assertUnprocessable();
        }
        $payload = ['statement_line_ids' => [$line], 'transaction_ids' => [$positive->transactions->first()->id]];
        $this->postJson($path, $payload)->assertCreated();
        $this->postJson($path, $payload)->assertUnprocessable();
    }

    public function test_unmatched_and_inconsistent_statements_cannot_close(): void
    {
        $s = $this->statement();
        $this->line($s);
        $this->postJson('/api/accounting/bank-statements/'.$s->id.'/close')->assertUnprocessable();
        $this->postJson('/api/accounting/bank-statements', ['bank_account_id' => $this->bankAccount->id,
            'period_start' => '2026-01-15', 'period_end' => '2026-02-15', 'opening_balance' => '0.00', 'closing_balance' => '0.00'])->assertUnprocessable();
    }

    public function test_create_voucher_without_a_payee(): void
    {
        $s = $this->statement('-15.25');
        $line = $this->line($s, '-15.25');
        $this->postJson('/api/accounting/bank-statements/'.$s->id.'/lines/'.$line.'/voucher', [
            'transaction_type_id' => $this->type->id,
            'counterparts' => [['chart_of_account_id' => $this->counterpart->id, 'amount' => '15.25']],
        ])->assertCreated()->assertJsonPath('voucher.vendor_id', null);
    }

    public function test_create_voucher_atomic_balance_and_direction(): void
    {
        $s = $this->statement('-15.25');
        $line = $this->line($s, '-15.25');
        $path = '/api/accounting/bank-statements/'.$s->id.'/lines/'.$line.'/voucher';
        $data = ['vendor_id' => $this->vendor->id, 'transaction_type_id' => $this->type->id, 'counterparts' => [['chart_of_account_id' => $this->counterpart->id, 'amount' => '10.00']]];
        $this->postJson($path, $data)->assertUnprocessable();
        $this->assertSame(0, TransactionEntry::count());
        $data['counterparts'][0]['amount'] = '15.25';
        $this->postJson($path, $data)->assertCreated()->assertJsonPath('voucher.transactions.0.credit_amount', '15.25');
        $this->postJson($path, $data)->assertUnprocessable();
        $this->assertSame(1, TransactionEntry::count());
    }

    public function test_import_preview_commit_and_duplicate_detection(): void
    {
        $contents = "transaction_date,reference,description,amount,running_balance\n2026-01-10,R1,Deposit,100.00,100.00\n";
        $data = ['bank_account_id' => $this->bankAccount->id, 'period_start' => '2026-01-01', 'period_end' => '2026-01-31', 'opening_balance' => '0.00', 'closing_balance' => '100.00'];
        $this->post('/api/accounting/bank-statements/preview', $data + ['file' => UploadedFile::fake()->createWithContent('statement.csv', $contents)], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('valid', true);
        $this->assertSame(0, BankStatement::count());
        $s = $this->post('/api/accounting/bank-statements', $data + ['file' => UploadedFile::fake()->createWithContent('statement.csv', $contents)], ['Accept' => 'application/json'])->assertCreated()->json('id');
        $this->assertSame(1, BankStatement::find($s)->lines()->count());
        Storage::disk('local')->assertExists(BankStatement::find($s)->source_file_path);
        $this->post('/api/accounting/bank-statements', $data + ['file' => UploadedFile::fake()->createWithContent('statement.csv', $contents)], ['Accept' => 'application/json'])->assertUnprocessable();
    }

    public function test_permissions_are_independent(): void
    {
        $this->actor->syncPermissions(['view bank reconciliation']);
        $this->getJson('/api/accounting/bank-accounts')->assertOk();
        $this->postJson('/api/accounting/bank-statements', [])->assertForbidden();
        $this->actor->givePermissionTo('manage bank reconciliation');
        $s = $this->statement('0.00');
        $this->postJson('/api/accounting/bank-statements/'.$s->id.'/close')->assertForbidden();
        $this->actor->givePermissionTo('close bank reconciliation');
        $this->postJson('/api/accounting/bank-statements/'.$s->id.'/close')->assertOk();
        $this->actor->syncPermissions([]);
        $this->getJson('/api/accounting/bank-accounts')->assertForbidden();
    }

    public function test_decimal_totals_and_suggestions(): void
    {
        $this->assertSame('0.30', (string) Money::sum([Money::value('0.10'), Money::value('0.20')]));
        $s = $this->statement();
        $line = $this->line($s);
        $entry = $this->voucher();
        $this->voucher('100.00', '2026-01-12');
        $suggestions = app(BankReconciliationService::class)->suggestions($s);
        $this->assertSame($line, $suggestions[0]['statement_line_id']);
        $this->assertSame($entry->transactions->first()->id, $suggestions[0]['candidates'][0]['transaction_id']);
    }

    public function test_many_to_one_and_many_to_many_matching(): void
    {
        $s = $this->statement('200.00');
        $path = '/api/accounting/bank-statements/'.$s->id.'/matches';
        $first = [$this->line($s, '25.00'), $this->line($s, '75.00')];
        $a = $this->voucher();
        $this->postJson($path, ['statement_line_ids' => $first, 'transaction_ids' => [$a->transactions->first()->id]])->assertCreated();
        $second = [$this->line($s, '45.00'), $this->line($s, '55.00')];
        $b = $this->voucher('30.00');
        $c = $this->voucher('70.00');
        $this->postJson($path, ['statement_line_ids' => $second, 'transaction_ids' => [$b->transactions->first()->id, $c->transactions->first()->id]])->assertCreated();
        $this->postJson('/api/accounting/bank-statements/'.$s->id.'/close')->assertOk();
    }

    public function test_mapping_rejects_duplicate_non_asset_and_wrong_opening_balance(): void
    {
        $payload = ['chart_of_account_id' => $this->bankAccount->chart_of_account_id, 'bank_name' => 'Test Bank',
            'nickname' => 'New account', 'account_number' => '002', 'currency' => 'NPR', 'reconciliation_start_date' => '2026-01-01', 'opening_balance' => '0.00', 'is_active' => true];
        $this->getJson('/api/accounting/bank-accounts/options')->assertOk()->assertJsonMissingPath('banks');
        $this->getJson('/api/accounting/bank-accounts')->assertOk()->assertJsonMissingPath('0.bank');
        $this->postJson('/api/accounting/bank-accounts', $payload)->assertUnprocessable();
        $expense = AccountType::create(['name' => 'Expenses', 'slug' => 'expenses', 'status' => true]);
        $subtype = AccountSubType::create(['user_id' => $this->actor->id, 'account_type_id' => $expense->id, 'code' => 'expense', 'name' => 'Expenses category']);
        $this->counterpart->update(['account_sub_type_id' => $subtype->id]);
        $payload['chart_of_account_id'] = $this->counterpart->id;
        $this->postJson('/api/accounting/bank-accounts', $payload)->assertUnprocessable();
        $this->counterpart->update(['account_sub_type_id' => $this->bankAccount->chartOfAccount->account_sub_type_id]);
        $payload['opening_balance'] = '100.00';
        $this->postJson('/api/accounting/bank-accounts', $payload)->assertUnprocessable();
        $payload['is_active'] = false;
        $this->postJson('/api/accounting/bank-accounts', $payload)->assertCreated();
        $this->deleteJson('/api/chart-of-accounts/'.$this->bankAccount->chart_of_account_id)->assertUnprocessable();
        $this->deleteJson('/api/account-sub-types/'.$this->bankAccount->chartOfAccount->account_sub_type_id)->assertUnprocessable();
    }

    public function test_import_reports_row_errors_and_supports_xlsx_without_formula_evaluation(): void
    {
        $period = ['period_start' => '2026-01-01', 'period_end' => '2026-01-31', 'opening_balance' => '0.00', 'closing_balance' => '100.00'];
        $import = app(BankStatementImport::class);
        $bad = "transaction_date,reference,description,amount,running_balance\n2026-02-10,R1,Wrong date,100.001,9\n";
        $result = $import->parse(UploadedFile::fake()->createWithContent('bad.csv', $bad), $period);
        $this->assertFalse($result['valid']);
        $this->assertSame(2, $result['errors'][0]['row']);
        $book = new Spreadsheet;
        $book->getActiveSheet()->fromArray([BankStatementImport::HEADERS, ['2026-01-10', 'R1', 'Deposit', '100.00', '100.00']]);
        $stream = fopen('php://memory', 'w+');
        (new Xlsx($book))->save($stream);
        rewind($stream);
        $bytes = stream_get_contents($stream);
        fclose($stream);
        $this->assertTrue($import->parse(UploadedFile::fake()->createWithContent('valid.xlsx', $bytes), $period)['valid']);
        $book->getActiveSheet()->setCellValue('D2', '=50+50');
        $stream = fopen('php://memory', 'w+');
        (new Xlsx($book))->save($stream);
        rewind($stream);
        $bytes = stream_get_contents($stream);
        fclose($stream);
        $this->assertFalse($import->parse(UploadedFile::fake()->createWithContent('formula.xlsx', $bytes), $period)['valid']);
        $book->disconnectWorksheets();
    }

    public function test_exclusion_requires_reason_and_cannot_hide_a_balance_difference(): void
    {
        $s = $this->statement();
        $line = $this->line($s);
        $path = '/api/accounting/bank-statements/'.$s->id;
        $this->postJson($path.'/lines/'.$line.'/exclude', ['excluded' => true])->assertUnprocessable();
        $this->postJson($path.'/lines/'.$line.'/exclude', ['excluded' => true, 'reason' => 'Duplicate'])->assertOk();
        $this->postJson($path.'/close')->assertUnprocessable();
        $this->putJson($path, ['closing_balance' => '0.00'])->assertOk();
        $this->postJson($path.'/close')->assertOk();
        $this->postJson($path.'/lines/'.$line.'/exclude', ['excluded' => false])->assertUnprocessable();
    }

    public function test_cross_account_and_partial_matches_are_rejected(): void
    {
        $s = $this->statement();
        $line = $this->line($s);
        $entry = $this->voucher('40.00');
        $path = '/api/accounting/bank-statements/'.$s->id.'/matches';
        $this->postJson($path, ['statement_line_ids' => [$line], 'transaction_ids' => [$entry->transactions->first()->id]])->assertUnprocessable();
        $this->postJson($path, ['statement_line_ids' => [$line], 'transaction_ids' => [$entry->transactions->last()->id]])->assertUnprocessable();
    }
}
