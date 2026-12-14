<?php

namespace Tests\Feature;

use App\Models\Account\AccountSubType;
use App\Models\Account\AccountType;
use App\Models\Account\BankAccount;
use App\Models\Account\ChartOfAccount;
use App\Models\Account\TransactionEntry;
use App\Models\Account\TransactionType;
use App\Models\Branch;
use App\Models\Client;
use App\Models\FiscalYear;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\Support\AccountingTestDatabase;
use Tests\TestCase;

/** Ledger Report: per sub type / ledger, opening balance, lines with running balance, totals. */
class LedgerReportTest extends TestCase
{
    use AccountingTestDatabase;

    private AccountSubType $cashAndBank;

    private ChartOfAccount $bank;

    private ChartOfAccount $cash;

    private ChartOfAccount $rent;

    private TransactionType $journal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpAccountingDatabase();
        Schema::table('users', fn (Blueprint $t) => $t->unsignedBigInteger('branch_id')->nullable());
        // Voucher branch = the branch of the voucher's policy.
        Schema::create('policies', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('branch_id')->nullable();
        });
        foreach (['2026_10_04_000000_create_branches_table.php', '2026_10_15_000000_add_disabled_to_branches_table.php',
            '2026_11_18_000001_add_bank_name_to_bank_accounts.php', '2026_12_22_000002_add_hierarchy_to_account_groups.php'] as $file) {
            (require database_path('migrations/'.$file))->up();
        }

        $assets = AccountType::create(['name' => 'Assets', 'slug' => 'assets', 'status' => true]);
        $expenses = AccountType::create(['name' => 'Expenses', 'slug' => 'expenses', 'status' => true]);
        $this->cashAndBank = AccountSubType::create(['user_id' => $this->actor->id, 'account_type_id' => $assets->id, 'code' => 'X.10', 'name' => 'Cash and bank']);
        $office = AccountSubType::create(['user_id' => $this->actor->id, 'account_type_id' => $expenses->id, 'code' => 'Y.10', 'name' => 'Office costs']);
        $ledger = fn (AccountSubType $sub, string $code, string $name) => ChartOfAccount::create([
            'user_id' => $this->actor->id, 'account_sub_type_id' => $sub->id, 'code' => $code, 'account_name' => $name, 'budget_code' => 'N/A',
        ]);
        $this->bank = $ledger($this->cashAndBank, 'X10.01', 'Bank');
        $this->cash = $ledger($this->cashAndBank, 'X10.02', 'Cash');
        $this->rent = $ledger($office, 'Y10.01', 'Office Rent');
        $this->journal = TransactionType::where('slug', TransactionType::JOURNAL_VOUCHER)->firstOrFail();
        FiscalYear::create(['fiscal_year' => '2026/27', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
            'year_of_operation' => '1', 'report_year' => '2026', 'is_default' => true]);
    }

    /** Posts a journal voucher: Dr $debit / Cr $credit for $amount; returns its id. */
    private function postVoucher(string $date, ChartOfAccount $debit, ChartOfAccount $credit, string $amount, array $debitExtra = [], ?string $narration = null): int
    {
        return $this->postJson('/api/transaction-entries', [
            'transaction_type_id' => $this->journal->id,
            'transaction_date' => $date,
            'description' => $narration,
            'transactions' => [
                $debitExtra + ['chart_of_account_id' => $debit->id, 'debit_amount' => $amount, 'credit_amount' => null],
                ['chart_of_account_id' => $credit->id, 'debit_amount' => null, 'credit_amount' => $amount],
            ],
        ])->assertCreated()->json('id');
    }

    private function report(array $query): array
    {
        return $this->getJson('/api/accounting/ledger-report?'.http_build_query($query))->assertOk()->json();
    }

    /** The ledger section with this chart of accounts id. */
    private function ledger(array $report, int $id): ?array
    {
        foreach ($report['sub_types'] as $subType) {
            foreach ($subType['ledgers'] as $ledger) {
                if ($ledger['chart_of_account_id'] === $id) {
                    return $ledger;
                }
            }
        }

        return null;
    }

    public function test_opening_balance_and_period_boundaries(): void
    {
        $this->postVoucher('2026-03-31', $this->bank, $this->cash, '100.00');
        $first = $this->postVoucher('2026-04-01', $this->rent, $this->bank, '30.00');
        $second = $this->postVoucher('2026-04-01', $this->bank, $this->cash, '5.50');
        $this->postVoucher('2026-05-01', $this->bank, $this->cash, '999.00');

        $bank = $this->ledger($this->report([
            'chart_of_account_id' => $this->bank->id, 'date_from' => '2026-04-01', 'date_to' => '2026-04-30',
        ]), $this->bank->id);

        $this->assertSame(100.0, (float) $bank['opening_balance']);
        $this->assertSame([$first, $second], array_column($bank['lines'], 'entry_id'));
        $this->assertSame([70.0, 75.5], array_map('floatval', array_column($bank['lines'], 'balance')));
        $this->assertSame([5.5, 30.0, 75.5], [(float) $bank['total_debit'], (float) $bank['total_credit'], (float) $bank['closing_balance']]);
    }

    public function test_soft_deleted_lines_are_not_counted(): void
    {
        $id = $this->postVoucher('2026-06-01', $this->bank, $this->cash, '40.00');
        $this->putJson("/api/transaction-entries/{$id}", [
            'transaction_type_id' => $this->journal->id,
            'transaction_date' => '2026-06-01',
            'transactions' => [
                ['chart_of_account_id' => $this->bank->id, 'debit_amount' => '60.00'],
                ['chart_of_account_id' => $this->cash->id, 'credit_amount' => '60.00'],
            ],
        ])->assertOk();

        $bank = $this->ledger($this->report(['chart_of_account_id' => $this->bank->id, 'fiscal_year_id' => FiscalYear::value('id')]), $this->bank->id);

        $this->assertCount(1, $bank['lines']);
        $this->assertSame(60.0, (float) $bank['closing_balance']);
    }

    public function test_deleted_voucher_is_excluded(): void
    {
        $this->postVoucher('2026-06-01', $this->bank, $this->cash, '10.00');
        $gone = $this->postVoucher('2026-06-02', $this->bank, $this->cash, '25.00');
        $this->deleteJson("/api/transaction-entries/{$gone}")->assertNoContent();

        $bank = $this->ledger($this->report(['chart_of_account_id' => $this->bank->id]), $this->bank->id);

        $this->assertNotContains($gone, array_column($bank['lines'], 'entry_id'));
        $this->assertSame(10.0, (float) $bank['closing_balance']);
    }

    public function test_sub_type_scope_groups_ledgers_and_totals(): void
    {
        $this->postVoucher('2026-06-01', $this->bank, $this->cash, '80.00');
        $this->postVoucher('2026-06-02', $this->rent, $this->bank, '15.00');

        $report = $this->report(['account_sub_type_id' => $this->cashAndBank->id]);

        $this->assertCount(1, $report['sub_types']);
        $subType = $report['sub_types'][0];
        $this->assertSame(['X10.01', 'X10.02'], array_column($subType['ledgers'], 'code'));
        $this->assertSame(['X.10', 'Cash and bank', 'Assets'], [$subType['code'], $subType['name'], $subType['account_type']]);
        // Debits: Bank 80. Credits: Bank 15 + Cash 80. Closing: Bank 65 Dr + Cash 80 Cr = 15 Cr.
        $this->assertSame([80.0, 95.0, -15.0], [(float) $subType['total_debit'], (float) $subType['total_credit'], (float) $subType['closing_balance']]);
    }

    public function test_ledger_without_activity_or_opening_is_omitted(): void
    {
        $this->postVoucher('2026-06-01', $this->bank, $this->rent, '12.00');

        $report = $this->report(['account_sub_type_id' => $this->cashAndBank->id]);

        $this->assertSame(['X10.01'], array_column($report['sub_types'][0]['ledgers'], 'code'));
    }

    public function test_scope_is_required(): void
    {
        $this->getJson('/api/accounting/ledger-report?date_from=2026-01-01&date_to=2026-12-31')
            ->assertUnprocessable()->assertJsonValidationErrors(['scope']);
    }

    public function test_defaults_to_the_fiscal_year_covering_today_or_the_given_year(): void
    {
        $report = $this->report(['chart_of_account_id' => $this->bank->id, 'fiscal_year_id' => FiscalYear::value('id')]);

        $this->assertSame(['2026-01-01', '2026-12-31', '2026/27'], [$report['from'], $report['to'], $report['fiscal_year']['fiscal_year']]);
    }

    public function test_line_fields(): void
    {
        $id = $this->postVoucher('2026-06-01', $this->bank, $this->cash, '7.00',
            ['general_ledger' => 'Counter cash', 'description' => 'Float top-up', 'cheque_number' => 'CHQ-9'], 'June float');

        $line = $this->ledger($this->report(['chart_of_account_id' => $this->bank->id]), $this->bank->id)['lines'][0];

        $this->assertSame([$id, 'Journal Voucher', 'journal-voucher', 'Counter cash', 'Float top-up', 'CHQ-9', 'June float', '2026-06-01'],
            [$line['entry_id'], $line['voucher_type'], $line['voucher_slug'], $line['particulars'], $line['description'], $line['cheque_number'], $line['narration'], $line['date']]);
        $this->assertStringStartsWith('JV-', $line['voucher_no']);
    }

    public function test_party_name_on_party_tagged_lines(): void
    {
        $clientId = DB::table('clients')->insertGetId(['c_name' => 'Ram Bahadur', 'code' => 'C-1']);
        $entry = TransactionEntry::create(['user_id' => $this->actor->id, 'transaction_type_id' => $this->journal->id,
            'voucher_no' => 'JV-X-1', 'transaction_date' => '2026-06-01']);
        $entry->transactions()->create(['chart_of_account_id' => $this->bank->id, 'debit_amount' => '9.00',
            'party_type' => Client::class, 'party_id' => $clientId]);
        $entry->transactions()->create(['chart_of_account_id' => $this->cash->id, 'credit_amount' => '9.00']);

        $report = $this->report(['account_sub_type_id' => $this->cashAndBank->id]);

        $this->assertSame('Ram Bahadur', $this->ledger($report, $this->bank->id)['lines'][0]['party']);
        $this->assertNull($this->ledger($report, $this->cash->id)['lines'][0]['party']);
    }

    private const KEYS = ['opening_debit', 'opening_credit', 'period_debit', 'period_credit', 'closing_debit', 'closing_credit'];

    private function tree(array $query = []): array
    {
        return $this->getJson('/api/accounting/ledger-report/tree?'.http_build_query($query))->assertOk()->json();
    }

    /** The six amounts of a tree node, in KEYS order. */
    private function amounts(array $node): array
    {
        return array_map(fn (string $key) => (float) $node[$key], self::KEYS);
    }

    /** Ledger nodes of the tree keyed by chart of accounts id. */
    private function treeLedgers(array $tree): array
    {
        $ledgers = [];
        $walk = function (array $nodes) use (&$walk, &$ledgers): void {
            foreach ($nodes as $node) {
                if ($node['kind'] === 'ledger') {
                    $ledgers[$node['chart_of_account_id']] = $node;
                } else {
                    $walk($node['children']);
                }
            }
        };
        foreach ($tree['types'] as $type) {
            $walk($type['children']);
        }

        return $ledgers;
    }

    public function test_tree_nets_each_ledger_and_adds_parents_by_column(): void
    {
        $this->postVoucher('2026-03-31', $this->bank, $this->cash, '100.00');
        $this->postVoucher('2026-04-10', $this->rent, $this->bank, '30.00');

        $tree = $this->tree(['date_from' => '2026-04-01', 'date_to' => '2026-04-30']);
        $ledgers = $this->treeLedgers($tree);

        $this->assertSame([100.0, 0.0, 0.0, 30.0, 70.0, 0.0], $this->amounts($ledgers[$this->bank->id]));
        $this->assertSame([0.0, 100.0, 0.0, 0.0, 0.0, 100.0], $this->amounts($ledgers[$this->cash->id]));
        $this->assertSame(['Assets', 'Expenses'], array_column($tree['types'], 'name'));
        $subType = $tree['types'][0]['children'][0];
        $this->assertSame(['X.10', 'Cash and bank'], [$subType['code'], $subType['name']]);
        $this->assertSame(['X10.01', 'X10.02'], array_column($subType['children'], 'code'));
        $this->assertSame([100.0, 100.0, 0.0, 30.0, 70.0, 100.0], $this->amounts($subType));
        $this->assertSame([100.0, 100.0, 0.0, 30.0, 70.0, 100.0], $this->amounts($tree['types'][0]));
        $this->assertSame([100.0, 100.0, 30.0, 30.0, 100.0, 100.0], $this->amounts($tree['total']));
    }

    public function test_tree_has_no_float_residue(): void
    {
        $this->postVoucher('2026-06-01', $this->bank, $this->cash, '0.10');
        $this->postVoucher('2026-06-02', $this->bank, $this->cash, '0.20');

        $this->assertSame(0.3, $this->tree()['total']['period_debit']);
    }

    public function test_tree_omits_empty_ledgers_and_parents(): void
    {
        $this->postVoucher('2026-02-01', $this->bank, $this->cash, '5.00');
        $this->postVoucher('2026-02-02', $this->cash, $this->bank, '5.00');

        $tree = $this->tree(['date_from' => '2026-04-01', 'date_to' => '2026-04-30']);

        $this->assertSame([], $tree['types']);
        $this->assertSame([0.0, 0.0, 0.0, 0.0, 0.0, 0.0], $this->amounts($tree['total']));
    }

    public function test_tree_excludes_deleted_and_replaced_lines(): void
    {
        $id = $this->postVoucher('2026-06-01', $this->bank, $this->cash, '40.00');
        $this->putJson("/api/transaction-entries/{$id}", [
            'transaction_type_id' => $this->journal->id,
            'transaction_date' => '2026-06-01',
            'transactions' => [
                ['chart_of_account_id' => $this->bank->id, 'debit_amount' => '60.00'],
                ['chart_of_account_id' => $this->cash->id, 'credit_amount' => '60.00'],
            ],
        ])->assertOk();
        $gone = $this->postVoucher('2026-06-02', $this->bank, $this->cash, '25.00');
        $this->deleteJson("/api/transaction-entries/{$gone}")->assertNoContent();

        $this->assertSame(60.0, (float) $this->treeLedgers($this->tree())[$this->bank->id]['closing_debit']);
    }

    public function test_voucher_type_filter_narrows_opening_period_and_closing(): void
    {
        $this->postVoucher('2026-03-01', $this->bank, $this->cash, '11.00');
        $this->postVoucher('2026-06-01', $this->bank, $this->cash, '22.00');
        $other = TransactionType::where('slug', '!=', TransactionType::JOURNAL_VOUCHER)->firstOrFail();
        foreach (['2026-03-02', '2026-06-02'] as $date) {
            $entry = TransactionEntry::create(['user_id' => $this->actor->id, 'transaction_type_id' => $other->id,
                'voucher_no' => "O-{$date}", 'transaction_date' => $date]);
            $entry->transactions()->create(['chart_of_account_id' => $this->bank->id, 'debit_amount' => '500.00']);
        }
        $query = ['transaction_type_id' => $this->journal->id, 'date_from' => '2026-04-01', 'date_to' => '2026-12-31'];

        $this->assertSame([11.0, 0.0, 22.0, 0.0, 33.0, 0.0], $this->amounts($this->treeLedgers($this->tree($query))[$this->bank->id]));
        $bank = $this->ledger($this->report($query + ['chart_of_account_id' => $this->bank->id]), $this->bank->id);
        $this->assertSame([11.0, 33.0], [(float) $bank['opening_balance'], (float) $bank['closing_balance']]);
    }

    public function test_branch_filter_uses_policy_branch(): void
    {
        $branch = Branch::create(['branch_name_english' => 'Pokhara']);
        $policyId = DB::table('policies')->insertGetId(['branch_id' => $branch->id]);
        $tagged = $this->postVoucher('2026-06-01', $this->bank, $this->cash, '15.00');
        TransactionEntry::whereKey($tagged)->update(['policy_id' => $policyId]);
        $this->postVoucher('2026-06-02', $this->bank, $this->cash, '4.00');
        $bank = ['chart_of_account_id' => $this->bank->id];

        $this->assertSame(15.0, (float) $this->treeLedgers($this->tree(['branch_id' => $branch->id]))[$this->bank->id]['closing_debit']);
        $this->assertSame(19.0, (float) $this->treeLedgers($this->tree())[$this->bank->id]['closing_debit']);
        $this->assertSame(15.0, (float) $this->ledger($this->report($bank + ['branch_id' => $branch->id]), $this->bank->id)['closing_balance']);
        $this->assertSame(19.0, (float) $this->ledger($this->report($bank), $this->bank->id)['closing_balance']);
    }

    public function test_tree_rejects_reversed_dates(): void
    {
        $this->getJson('/api/accounting/ledger-report/tree?date_from=2026-05-01&date_to=2026-04-01')
            ->assertUnprocessable()->assertJsonValidationErrors(['date_to']);
    }

    public function test_branches_list(): void
    {
        Branch::create(['branch_name_english' => 'Pokhara', 'branch_code' => 'PKR']);
        Branch::create(['branch_name_english' => 'Biratnagar', 'disabled' => true]);

        $branches = $this->getJson('/api/accounting/ledger-report/branches')->assertOk()->json('branches');

        $this->assertSame(['Biratnagar', 'Pokhara'], array_column($branches, 'branch_name_english'));
        $this->assertSame('PKR', $branches[1]['branch_code']);
    }

    public function test_rejects_a_period_reversed_by_a_defaulted_date(): void
    {
        // Date to left blank falls back to the fiscal year end, which is before Date from.
        $this->getJson('/api/accounting/ledger-report/tree?fiscal_year_id='.FiscalYear::value('id').'&date_from=2027-02-01')
            ->assertUnprocessable()->assertJsonValidationErrors(['date_to']);
    }

    public function test_branches_list_includes_deleted_branches(): void
    {
        Branch::create(['branch_name_english' => 'Dharan'])->delete();

        $branches = $this->getJson('/api/accounting/ledger-report/branches')->assertOk()->json('branches');

        $this->assertSame(['Dharan'], array_column($branches, 'branch_name_english'));
        $this->assertNotNull($branches[0]['deleted_at']);
    }

    public function test_branch_user_only_sees_their_own_branch(): void
    {
        $own = Branch::create(['branch_name_english' => 'Pokhara']);
        $other = Branch::create(['branch_name_english' => 'Dharan']);
        foreach ([[$own->id, '15.00'], [$other->id, '40.00'], [null, '4.00']] as [$branchId, $amount]) {
            $voucher = $this->postVoucher('2026-06-01', $this->bank, $this->cash, $amount);
            if ($branchId) {
                TransactionEntry::whereKey($voucher)->update(['policy_id' => DB::table('policies')->insertGetId(['branch_id' => $branchId])]);
            }
        }
        $this->actor->forceFill(['branch_id' => $own->id])->save();

        // Asking for another branch, or for none, still gives only the user's own.
        foreach ([[], ['branch_id' => $other->id]] as $query) {
            $this->assertSame(15.0, (float) $this->treeLedgers($this->tree($query))[$this->bank->id]['closing_debit']);
            $ledger = $this->ledger($this->report($query + ['chart_of_account_id' => $this->bank->id]), $this->bank->id);
            $this->assertSame(15.0, (float) $ledger['closing_balance']);
        }
        $options = $this->getJson('/api/accounting/ledger-report/branches')->assertOk()->json();
        $this->assertSame([$own->id, ['Pokhara']], [$options['pinned_branch_id'], array_column($options['branches'], 'branch_name_english')]);

        // A super admin is not limited, even with a branch on their account.
        $this->actor->assignRole(Role::create(['name' => 'super_admin', 'guard_name' => 'sanctum']));
        $this->assertSame(59.0, (float) $this->treeLedgers($this->tree())[$this->bank->id]['closing_debit']);
        $this->assertNull($this->getJson('/api/accounting/ledger-report/branches')->json('pinned_branch_id'));
    }

    private function group(string $code, ?AccountSubType $parent = null, ?int $order = null): AccountSubType
    {
        return AccountSubType::create(['user_id' => $this->actor->id, 'account_type_id' => $this->cashAndBank->account_type_id,
            'code' => $code, 'name' => "Group {$code}", 'parent_id' => $parent?->id, 'sort_order' => $order]);
    }

    /** Assets → Current (X.00) → { Cash and bank (X.10) → Bank, Cash }; returns the new top group. */
    private function nestCashAndBank(): AccountSubType
    {
        $current = $this->group('X.00');
        $this->cashAndBank->update(['parent_id' => $current->id]);

        return $current;
    }

    /** Codes of a node list, depth first, ledgers and groups alike. */
    private function codes(array $nodes): array
    {
        return array_merge([], ...array_map(fn (array $node) => [$node['code'], ...$this->codes($node['children'] ?? [])], $nodes));
    }

    public function test_tree_totals_add_up_through_nested_groups_and_scope_includes_them(): void
    {
        $current = $this->group('X.00');
        $middle = $this->group('X.05', $current);
        $this->cashAndBank->update(['parent_id' => $middle->id]);
        $this->postVoucher('2026-06-01', $this->bank, $this->rent, '25.00');

        $tree = $this->tree(['account_sub_type_id' => $current->id]);

        $this->assertSame(['Assets'], array_column($tree['types'], 'name'));
        $this->assertSame(['X.00', 'X.05', 'X.10', 'X10.01'], $this->codes($tree['types'][0]['children']));
        $top = $tree['types'][0]['children'][0];
        $this->assertSame([0.0, 0.0, 25.0, 0.0, 25.0, 0.0], $this->amounts($top));
        $this->assertSame([0.0, 0.0, 25.0, 0.0, 25.0, 0.0], $this->amounts($tree['total']));
        $this->assertSame(25.0, (float) $this->ledger($this->report(['account_sub_type_id' => $current->id]), $this->bank->id)['closing_balance']);
        // Scoped to a middle group, the tree starts there.
        $this->assertSame('X.05', $this->tree(['account_sub_type_id' => $middle->id])['types'][0]['children'][0]['code']);
    }

    public function test_groups_and_ledgers_share_one_order(): void
    {
        $this->group('X.20', $this->cashAndBank, 2);
        $petty = ChartOfAccount::create(['user_id' => $this->actor->id, 'account_sub_type_id' => AccountSubType::where('code', 'X.20')->value('id'),
            'code' => 'X20.01', 'account_name' => 'Petty', 'budget_code' => 'N/A']);
        $this->cash->update(['sort_order' => 1]);
        $this->bank->update(['sort_order' => 3]);
        $this->postVoucher('2026-06-01', $this->bank, $this->cash, '5.00');
        $this->postVoucher('2026-06-02', $petty, $this->cash, '1.00');

        $group = $this->tree(['account_sub_type_id' => $this->cashAndBank->id])['types'][0]['children'][0];

        $this->assertSame(['X10.02', 'X.20', 'X10.01'], array_column($group['children'], 'code'));
    }

    public function test_hiding_closed_rows_keeps_totals(): void
    {
        $this->nestCashAndBank();
        // Bank takes 8 and pays 8; Cash and Rent keep balances.
        $this->postVoucher('2026-06-01', $this->bank, $this->cash, '8.00');
        $this->postVoucher('2026-06-02', $this->rent, $this->bank, '8.00');

        $shown = $this->tree(['zero_balance' => 'hide_closed']);
        $all = $this->tree();

        $this->assertArrayNotHasKey($this->bank->id, $this->treeLedgers($shown));
        $this->assertArrayHasKey($this->bank->id, $this->treeLedgers($all));
        $this->assertSame($this->amounts($all['total']), $this->amounts($shown['total']));
        $this->assertSame($this->amounts($all['types'][0]), $this->amounts($shown['types'][0]));
        $this->assertSame(['X.00', 'X.10', 'X10.02'], $this->codes($shown['types'][0]['children']));
    }

    public function test_group_netting_to_zero_stays_while_its_ledgers_show(): void
    {
        $this->postVoucher('2026-06-01', $this->bank, $this->cash, '8.00');

        $tree = $this->tree(['zero_balance' => 'hide_closed']);

        $this->assertSame(['X.10', 'X10.01', 'X10.02'], $this->codes($tree['types'][0]['children']));
    }

    public function test_show_all_lists_unused_ledgers_empty_groups_and_types(): void
    {
        AccountType::create(['name' => 'Income', 'slug' => 'income', 'status' => true]);
        $this->group('X.30');

        $tree = $this->tree(['zero_balance' => 'all']);

        $this->assertSame(['Assets', 'Expenses', 'Income'], array_column($tree['types'], 'name'));
        $this->assertSame(['X.10', 'X10.01', 'X10.02', 'X.30'], $this->codes($tree['types'][0]['children']));
        $this->assertSame([0.0, 0.0, 0.0, 0.0, 0.0, 0.0], $this->amounts($tree['total']));
    }

    public function test_fcy_only_counts_ledgers_of_foreign_currency_bank_accounts(): void
    {
        foreach ([[$this->bank, 'USD'], [$this->cash, 'NPR']] as [$ledger, $currency]) {
            BankAccount::create(['chart_of_account_id' => $ledger->id, 'bank_name' => 'Test', 'nickname' => $currency, 'account_number' => $currency,
                'currency' => $currency, 'reconciliation_start_date' => '2026-01-01', 'opening_balance' => '0.00', 'is_active' => true]);
        }
        $this->postVoucher('2026-06-01', $this->bank, $this->cash, '8.00');

        foreach (['activity', 'all'] as $zero) {
            $tree = $this->tree(['fcy_only' => 1, 'zero_balance' => $zero]);
            $this->assertSame([$this->bank->id], array_keys($this->treeLedgers($tree)));
            $this->assertSame([0.0, 0.0, 8.0, 0.0, 8.0, 0.0], $this->amounts($tree['total']));
            $this->assertSame(['Assets'], array_column($tree['types'], 'name'));
        }
    }

    public function test_deleted_or_looping_parent_leaves_ledgers_in_the_tree(): void
    {
        $current = $this->nestCashAndBank();
        $this->postVoucher('2026-06-01', $this->bank, $this->cash, '8.00');
        DB::table('account_sub_types')->where('id', $current->id)->update(['deleted_at' => now()]);

        $this->assertSame(['X.10', 'X10.01', 'X10.02'], $this->codes($this->tree()['types'][0]['children']));

        DB::table('account_sub_types')->where('id', $current->id)->update(['deleted_at' => null, 'parent_id' => $this->cashAndBank->id]);
        $this->assertSame(8.0, (float) $this->tree()['total']['period_debit']);
        $this->assertCount(2, $this->treeLedgers($this->tree()));
    }

    public function test_scoping_a_group_keeps_the_money_of_its_deleted_subgroups(): void
    {
        $current = $this->nestCashAndBank();
        $this->postVoucher('2026-06-01', $this->bank, $this->cash, '8.00');
        $this->cashAndBank->delete();

        $all = $this->tree();
        $scoped = $this->tree(['account_sub_type_id' => $current->id]);

        $this->assertSame($this->amounts($all['total']), $this->amounts($scoped['total']));
        $this->assertSame(8.0, (float) $scoped['total']['period_debit']);
        $this->assertSame(8.0, (float) $this->ledger($this->report(['account_sub_type_id' => $current->id]), $this->bank->id)['closing_balance']);
    }

    public function test_show_all_leaves_out_unused_ledgers_of_deleted_groups(): void
    {
        $this->cashAndBank->delete();

        $this->assertSame([], array_intersect([$this->bank->id, $this->cash->id], array_keys($this->treeLedgers($this->tree(['zero_balance' => 'all'])))));
    }

    public function test_a_parent_of_another_account_type_is_ignored(): void
    {
        $current = $this->nestCashAndBank();
        DB::table('account_sub_types')->where('id', $current->id)->update(['account_type_id' => AccountType::where('slug', 'expenses')->value('id')]);
        $this->postVoucher('2026-06-01', $this->bank, $this->cash, '8.00');

        $this->assertSame(['Assets'], array_column($this->tree()['types'], 'name'));
    }
}
