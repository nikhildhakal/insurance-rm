<?php

namespace Tests\Support;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * In-memory SQLite accounting schema (vouchers, lines, chart of accounts, fiscal years) with a
 * signed-in accountant. Never touches the developer database from phpunit.xml.
 */
trait AccountingTestDatabase
{
    protected User $actor;

    protected function setUpAccountingDatabase(): void
    {
        config(['database.default' => 'accounting_test', 'database.connections.accounting_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ], 'cache.default' => 'array']);
        DB::purge('accounting_test');
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->string('code')->nullable();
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
        // Customers named on party-tagged lines.
        Schema::create('clients', function (Blueprint $t) {
            $t->id();
            $t->string('c_name');
            $t->string('code')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
        $migrations = [
            '2026_05_17_060209_create_permission_tables.php',
            '2026_08_18_103956_create_account_types_table.php',
            '2026_08_18_105137_create_account_sub_types_table.php',
            '2026_08_18_114406_create_chart_of_accounts_table.php',
            '2026_08_19_062647_create_transaction_types_table.php',
            '2026_08_19_063852_create_vendors_table.php',
            '2026_08_19_064340_create_transaction_entries_table.php',
            '2026_08_19_065627_create_transactions_table.php',
            // Saving a voucher checks bank reconciliation locks.
            '2026_09_21_070132_create_banks_table.php',
            '2026_09_30_100000_add_nepali_fields_to_banks_table.php',
            '2026_10_04_010000_create_bank_accounts_table.php',
            '2026_10_04_020000_create_bank_statements_table.php',
            '2026_10_04_030000_create_bank_statement_lines_table.php',
            '2026_10_04_040000_create_bank_reconciliation_match_tables.php',
            '2026_10_04_050000_create_bank_reconciliation_audit_tables.php',
            '2026_10_04_060000_change_transaction_amount_columns_to_decimal.php',
            '2026_10_05_010000_preserve_reconciled_transaction_history.php',
            '2026_11_15_000001_drop_banks_table.php',
            '2026_11_16_000001_remove_bank_institution_from_accounting_bank_accounts.php',
            '2026_10_05_020000_create_accounting_voucher_sequences_table.php',
            '2026_12_11_000006_add_prefix_to_accounting_voucher_sequences.php',
            '2026_10_07_040000_create_fiscal_years_table.php',
            '2026_12_11_000005_seed_policy_voucher_transaction_types.php',
            // Customer / agent tag on control-account lines.
            '2026_12_11_000002_add_party_to_transactions_table.php',
            '2026_12_21_000004_add_description_and_cheque_number_to_transactions.php',
            '2026_12_21_000005_rename_bank_reconciliation_voucher_to_bank_receipt.php',
        ];
        foreach ($migrations as $file) {
            (require database_path('migrations/'.$file))->up();
        }
        // The policy / client / source migrations use MySQL-only joins; add their columns directly.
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
        foreach (['view accounting', 'create accounting', 'edit accounting', 'delete accounting'] as $name) {
            $this->actor->givePermissionTo(Permission::create(['name' => $name, 'guard_name' => 'sanctum']));
        }
        Sanctum::actingAs($this->actor);
    }
}
