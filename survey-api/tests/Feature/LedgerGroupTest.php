<?php

namespace Tests\Feature;

use App\Models\Account\AccountSubType;
use App\Models\Account\AccountType;
use App\Models\Account\BankAccount;
use App\Models\Account\ChartOfAccount;
use Illuminate\Http\UploadedFile;
use Tests\Support\AccountingTestDatabase;
use Tests\TestCase;

/** Ledger groups (account sub types) nest under each other and carry a sort order. */
class LedgerGroupTest extends TestCase
{
    use AccountingTestDatabase;

    private AccountType $assets;

    private AccountType $income;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpAccountingDatabase();
        (require database_path('migrations/2026_11_18_000001_add_bank_name_to_bank_accounts.php'))->up();
        (require database_path('migrations/2026_12_22_000002_add_hierarchy_to_account_groups.php'))->up();
        $this->assets = AccountType::create(['name' => 'Assets', 'slug' => 'assets', 'status' => true]);
        $this->income = AccountType::create(['name' => 'Income', 'slug' => 'income', 'status' => true]);
    }

    private function group(string $code, ?AccountSubType $parent = null, ?AccountType $type = null): AccountSubType
    {
        return AccountSubType::create(['user_id' => $this->actor->id, 'code' => $code, 'name' => "Group {$code}",
            'account_type_id' => ($type ?? $this->assets)->id, 'parent_id' => $parent?->id]);
    }

    private function payload(AccountSubType $group, array $changes = []): array
    {
        return $changes + ['account_type_id' => $group->account_type_id, 'code' => $group->code, 'name' => $group->name];
    }

    public function test_group_is_saved_under_a_parent_with_a_sort_order(): void
    {
        $parent = $this->group('G1');

        $this->postJson('/api/account-sub-types', ['account_type_id' => $this->assets->id, 'code' => 'G2', 'name' => 'Child',
            'parent_id' => $parent->id, 'sort_order' => 3])
            ->assertCreated()->assertJsonPath('parent.code', 'G1')->assertJsonPath('sort_order', 3);
    }

    public function test_parent_must_have_the_same_account_type(): void
    {
        $parent = $this->group('G1', type: $this->income);

        $this->postJson('/api/account-sub-types', ['account_type_id' => $this->assets->id, 'code' => 'G2', 'name' => 'Child', 'parent_id' => $parent->id])
            ->assertUnprocessable()->assertJsonValidationErrors(['parent_id']);
    }

    public function test_group_cannot_sit_inside_itself_or_its_descendants(): void
    {
        $top = $this->group('G1');
        $child = $this->group('G2', $top);
        $grandchild = $this->group('G3', $child);

        foreach ([$top->id, $grandchild->id] as $parentId) {
            $this->putJson("/api/account-sub-types/{$top->id}", $this->payload($top, ['parent_id' => $parentId]))
                ->assertUnprocessable()->assertJsonValidationErrors(['parent_id']);
        }
        $this->assertNull($top->fresh()->parent_id);
        $this->assertEqualsCanonicalizing([$top->id, $child->id, $grandchild->id], AccountSubType::descendantIds($top->id));
    }

    public function test_update_without_parent_keeps_it_and_still_checks_the_type(): void
    {
        $child = $this->group('G2', $top = $this->group('G1'));

        $this->putJson("/api/account-sub-types/{$child->id}", $this->payload($child, ['name' => 'Renamed']))->assertOk();
        $this->assertSame($top->id, $child->fresh()->parent_id);
        $this->putJson("/api/account-sub-types/{$child->id}", $this->payload($child, ['name' => 'Renamed', 'account_type_id' => $this->income->id]))
            ->assertUnprocessable()->assertJsonValidationErrors(['parent_id']);
    }

    public function test_changing_a_top_groups_type_moves_its_descendants(): void
    {
        $top = $this->group('G1');
        $grandchild = $this->group('G3', $this->group('G2', $top));

        $this->putJson("/api/account-sub-types/{$top->id}", $this->payload($top, ['account_type_id' => $this->income->id]))->assertOk();

        $this->assertSame($this->income->id, $grandchild->fresh()->account_type_id);
    }

    public function test_bank_ledger_deep_in_a_group_keeps_the_whole_branch_under_assets(): void
    {
        $top = $this->group('G1');
        $child = $this->group('G2', $top);
        $ledger = ChartOfAccount::create(['user_id' => $this->actor->id, 'account_sub_type_id' => $child->id,
            'code' => 'L1', 'account_name' => 'Bank', 'budget_code' => 'N/A']);
        BankAccount::create(['chart_of_account_id' => $ledger->id, 'bank_name' => 'Test Bank', 'nickname' => 'Main', 'account_number' => '1',
            'currency' => 'NPR', 'reconciliation_start_date' => '2026-01-01', 'opening_balance' => '0.00', 'is_active' => true]);

        $this->putJson("/api/account-sub-types/{$top->id}", $this->payload($top, ['account_type_id' => $this->income->id]))
            ->assertUnprocessable();

        $this->assertSame([$this->assets->id, $this->assets->id], [$top->fresh()->account_type_id, $child->fresh()->account_type_id]);
    }

    public function test_group_with_child_groups_cannot_be_deleted(): void
    {
        $child = $this->group('G2', $top = $this->group('G1'));

        $this->deleteJson("/api/account-sub-types/{$top->id}")->assertUnprocessable();
        $this->deleteJson("/api/account-sub-types/{$child->id}")->assertNoContent();
        $this->deleteJson("/api/account-sub-types/{$top->id}")->assertNoContent();
    }

    public function test_ledger_sort_order_is_saved(): void
    {
        $this->postJson('/api/chart-of-accounts', ['account_sub_type_id' => $this->group('G1')->id, 'code' => 'L1',
            'account_name' => 'Cash', 'budget_code' => 'N/A', 'sort_order' => 2])
            ->assertCreated()->assertJsonPath('sort_order', 2);
    }

    public function test_import_accepts_the_ledger_group_code_header(): void
    {
        (require database_path('migrations/2026_12_11_000004_create_account_head_mappings_table.php'))->up();
        $this->group('G1');
        $file = UploadedFile::fake()->createWithContent('heads.csv',
            "Code,Account Name,Ledger Group Code,Budget Code,Order\nL1,Cash,G1,N/A,4\n");

        $this->post('/api/chart-of-accounts/import/preview', ['file' => $file], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('summary.create', 1);
    }

    public function test_changing_type_also_moves_deleted_subgroups(): void
    {
        $child = $this->group('G2', $top = $this->group('G1'));
        $child->delete();

        $this->putJson("/api/account-sub-types/{$top->id}", $this->payload($top, ['account_type_id' => $this->income->id]))->assertOk();

        $this->assertSame($this->income->id, AccountSubType::withTrashed()->find($child->id)->account_type_id);
    }

    public function test_order_has_an_upper_limit(): void
    {
        $top = $this->group('G1');

        $this->putJson("/api/account-sub-types/{$top->id}", $this->payload($top, ['sort_order' => 5000000000]))
            ->assertUnprocessable()->assertJsonValidationErrors(['sort_order']);
        $this->postJson('/api/chart-of-accounts', ['account_sub_type_id' => $top->id, 'code' => 'L1', 'account_name' => 'Cash',
            'budget_code' => 'N/A', 'sort_order' => 5000000000])->assertUnprocessable()->assertJsonValidationErrors(['sort_order']);
    }
}
