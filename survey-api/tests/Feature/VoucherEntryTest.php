<?php

namespace Tests\Feature;

use App\Models\Account\AccountSubType;
use App\Models\Account\AccountType;
use App\Models\Account\ChartOfAccount;
use App\Models\Account\TransactionEntry;
use App\Models\Account\TransactionType;
use App\Models\Account\Vendor;
use App\Models\FiscalYear;
use Illuminate\Support\Facades\Schema;
use Tests\Support\AccountingTestDatabase;
use Tests\TestCase;

/** Create Voucher forms: Journal, Payment and Bank Receipt vouchers. */
class VoucherEntryTest extends TestCase
{
    use AccountingTestDatabase;

    private Vendor $vendor;

    /** @var array{0: int, 1: int} */
    private array $accounts;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpAccountingDatabase();

        $asset = AccountType::create(['name' => 'Assets', 'slug' => 'assets', 'status' => true]);
        $sub = AccountSubType::create(['user_id' => $this->actor->id, 'account_type_id' => $asset->id, 'code' => 'X.10', 'name' => 'Cash and bank']);
        $this->accounts = [
            ChartOfAccount::create(['user_id' => $this->actor->id, 'account_sub_type_id' => $sub->id, 'code' => 'X10.01', 'account_name' => 'Bank', 'budget_code' => 'N/A'])->id,
            ChartOfAccount::create(['user_id' => $this->actor->id, 'account_sub_type_id' => $sub->id, 'code' => 'X10.02', 'account_name' => 'Expense', 'budget_code' => 'N/A'])->id,
        ];
        $this->vendor = Vendor::create(['user_id' => $this->actor->id, 'vendor_id' => 'V1', 'name' => 'Vendor']);
        FiscalYear::create(['fiscal_year' => '2026/27', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
            'year_of_operation' => '1', 'report_year' => '2026', 'is_default' => true]);
    }

    /** Balanced voucher payload; each $lines[i] is merged over line i. */
    private function payload(TransactionType $type, array $lines): array
    {
        return [
            'vendor_id' => $this->vendor->id,
            'transaction_type_id' => $type->id,
            'transaction_date' => '2026-06-01',
            'transactions' => array_map(fn (array $line, int $i) => $line + [
                'chart_of_account_id' => $this->accounts[$i % 2],
                'general_ledger' => null,
                'debit_amount' => null,
                'credit_amount' => null,
            ], $lines, array_keys($lines)),
        ];
    }

    public function test_bank_receipt_migration_renames_by_slug_and_reverses(): void
    {
        $type = TransactionType::where('slug', 'bank-receipt-voucher')->firstOrFail();
        $this->assertSame(['Bank Receipt Voucher', 'BRV'], [$type->name, $type->code]);

        $migration = require database_path('migrations/2026_12_21_000005_rename_bank_reconciliation_voucher_to_bank_receipt.php');
        $migration->down();
        $this->assertSame(['bank-reconciliation-voucher', 'Bank Reconciliation Voucher'], [$type->fresh()->slug, $type->fresh()->name]);

        $type->update(['name' => 'Renamed By Hand']);
        $migration->up();
        $this->assertSame(['bank-receipt-voucher', 'Bank Receipt Voucher', $type->id],
            [$type->fresh()->slug, $type->fresh()->name, $type->fresh()->id]);
    }

    public function test_bank_receipt_migration_moves_aside_a_legacy_type_with_the_same_name(): void
    {
        $migration = require database_path('migrations/2026_12_21_000005_rename_bank_reconciliation_voucher_to_bank_receipt.php');
        $migration->down();
        // A type staff created by hand earlier; its slug came from its name.
        $legacy = TransactionType::create(['user_id' => $this->actor->id, 'name' => 'Bank Receipt Voucher', 'slug' => 'bank-receipt-voucher']);

        $migration->up();
        $this->assertSame(['BRV'], TransactionType::where('slug', 'bank-receipt-voucher')->pluck('code')->all());
        $this->assertSame('Bank Receipt Voucher', TransactionType::where('code', 'BRV')->value('name'));
        $this->assertSame(['Bank Receipt Voucher (old)', 'bank-receipt-voucher-old'], [$legacy->fresh()->name, $legacy->fresh()->slug]);

        $migration->down();
        $this->assertSame('bank-reconciliation-voucher', TransactionType::where('code', 'BRV')->value('slug'));
        $this->assertSame('bank-receipt-voucher-old', $legacy->fresh()->slug);
    }

    public function test_transactions_have_description_and_cheque_number_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('transactions', ['description', 'cheque_number']));
    }

    private function type(string $slug): TransactionType
    {
        return TransactionType::where('slug', $slug)->firstOrFail();
    }

    public function test_line_description_and_cheque_number_are_saved(): void
    {
        $this->postJson('/api/transaction-entries', $this->payload($this->type(TransactionType::PAYMENT_VOUCHER), [
            ['debit_amount' => '50.00', 'description' => '  Office rent  ', 'cheque_number' => 'CHQ-77'],
            ['credit_amount' => '50.00', 'description' => '', 'cheque_number' => null],
        ]))->assertCreated()
            ->assertJsonPath('transactions.0.description', 'Office rent')
            ->assertJsonPath('transactions.0.cheque_number', 'CHQ-77')
            ->assertJsonPath('transactions.1.description', null)
            ->assertJsonPath('transactions.1.cheque_number', null);
    }

    public function test_manual_voucher_saves_without_a_payee(): void
    {
        $payload = $this->payload($this->type(TransactionType::JOURNAL_VOUCHER), [
            ['debit_amount' => '25.00'],
            ['credit_amount' => '25.00'],
        ]);
        unset($payload['vendor_id']);

        $this->postJson('/api/transaction-entries', $payload)->assertCreated()->assertJsonPath('vendor_id', null);
    }

    public function test_update_keeps_the_payee_it_is_sent(): void
    {
        $jv = $this->type(TransactionType::JOURNAL_VOUCHER);
        $lines = [['debit_amount' => '25.00'], ['credit_amount' => '25.00']];
        $id = $this->postJson('/api/transaction-entries', $this->payload($jv, $lines))->assertCreated()->json('id');

        $this->putJson("/api/transaction-entries/{$id}", $this->payload($jv, $lines))->assertOk()
            ->assertJsonPath('vendor_id', $this->vendor->id);
    }

    public function test_cheque_number_longer_than_50_is_rejected(): void
    {
        $this->postJson('/api/transaction-entries', $this->payload($this->type(TransactionType::BANK_RECEIPT_VOUCHER), [
            ['debit_amount' => '10.00', 'cheque_number' => str_repeat('9', 51)],
            ['credit_amount' => '10.00'],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['transactions.0.cheque_number']);
    }

    public function test_auto_type_is_rejected_with_bank_receipt_message(): void
    {
        $this->postJson('/api/transaction-entries', $this->payload($this->type(TransactionType::PREMIUM_VOUCHER), [
            ['debit_amount' => '10.00'],
            ['credit_amount' => '10.00'],
        ]))->assertUnprocessable()->assertJsonPath('errors.transaction_type_id.0',
            'Choose a Journal, Payment or Bank Receipt voucher. Other voucher types are posted automatically.');
    }

    public function test_fixed_types_cannot_be_renamed(): void
    {
        foreach (array_keys(TransactionType::TYPES) as $slug) {
            $type = $this->type($slug);
            $this->putJson("/api/transaction-types/{$type->id}", ['name' => 'Anything'])
                ->assertUnprocessable()
                ->assertJsonPath('errors.name.0', 'Fixed voucher types cannot be renamed or deleted.');
            $this->assertNotSame('Anything', $type->fresh()->name);
        }
    }

    public function test_legacy_type_can_be_renamed(): void
    {
        $legacy = TransactionType::create(['user_id' => $this->actor->id, 'name' => 'Old Contra', 'slug' => 'old-contra']);

        $this->putJson("/api/transaction-types/{$legacy->id}", ['name' => 'Contra Entry'])->assertOk()
            ->assertJsonPath('name', 'Contra Entry')
            ->assertJsonPath('slug', 'contra-entry');
    }

    public function test_legacy_type_cannot_take_a_fixed_type_name(): void
    {
        $legacy = TransactionType::create(['user_id' => $this->actor->id, 'name' => 'Old Contra', 'slug' => 'old-contra']);

        $this->putJson("/api/transaction-types/{$legacy->id}", ['name' => 'Claim Voucher'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name']);
        $this->assertSame('old-contra', $legacy->fresh()->slug);
    }

    public function test_fixed_types_cannot_be_deleted(): void
    {
        foreach (array_keys(TransactionType::TYPES) as $slug) {
            $type = $this->type($slug);
            $this->deleteJson("/api/transaction-types/{$type->id}")
                ->assertUnprocessable()
                ->assertJsonPath('errors.name.0', 'Fixed voucher types cannot be renamed or deleted.');
            $this->assertNull($type->fresh()->deleted_at);
        }
    }

    public function test_system_posted_payment_voucher_stays_locked(): void
    {
        $pv = $this->type(TransactionType::PAYMENT_VOUCHER);
        $entry = TransactionEntry::create([
            'user_id' => $this->actor->id, 'vendor_id' => $this->vendor->id, 'transaction_type_id' => $pv->id, 'voucher_no' => 'PV-20260601-0001',
            'transaction_date' => '2026-06-01', 'source_type' => 'deposit_refund', 'source_id' => 1,
        ]);
        $entry->transactions()->create(['chart_of_account_id' => $this->accounts[0], 'debit_amount' => '5.00']);
        $entry->transactions()->create(['chart_of_account_id' => $this->accounts[1], 'credit_amount' => '5.00']);

        $this->putJson("/api/transaction-entries/{$entry->id}", $this->payload($pv, [
            ['debit_amount' => '5.00', 'cheque_number' => 'CHQ-1'],
            ['credit_amount' => '5.00'],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['transaction_entry']);
    }

    public function test_bank_reconciliation_type_still_found_by_code(): void
    {
        $this->assertSame(TransactionType::BANK_RECEIPT_VOUCHER, TransactionType::where('code', 'BRV')->value('slug'));
        $this->getJson('/api/transaction-types?manual=1&per_page=500')->assertOk()
            ->assertJsonFragment(['code' => 'BRV', 'name' => 'Bank Receipt Voucher']);
    }
}
