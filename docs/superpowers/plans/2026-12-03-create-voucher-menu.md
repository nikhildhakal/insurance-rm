# Create Voucher Menu Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace "Create Transaction" with a separate **Create Voucher** menu that has three submenus (Journal Voucher, Payment Voucher, Bank Receipt Voucher), each opening its own form. Each form has a Narration box below the lines, a per-line Description column, and, for Payment and Bank Receipt, a per-line Cheque Number column. Fixed voucher types can no longer be renamed or deleted.

**Architecture:** One shared form component (`VoucherForm.vue`, renamed from `TransactionCreate.vue`) takes a `voucherType` slug prop. `lib/voucherForms.js` holds one config object per slug (path, label, whether the line has bank columns), and the menus, workspace tabs, router and the voucher list's Edit link all read it. On the backend, `transactions` gets two nullable columns (`description`, `cheque_number`). The BRV type row is renamed in place to slug `bank-receipt-voucher`, name "Bank Receipt Voucher", keeping code `BRV`. `TransactionTypeController::update` rejects fixed types.

**Tech Stack:** Laravel 12 / PHP 8.4, PHPUnit (`php artisan test <file>`, in-memory SQLite harness like `tests/Feature/BankReconciliationTest.php`). Vue 3 `<script setup>`, `node --test` for `src/lib/*.test.js`.

**Spec:** The user's request (2026-12-03), plus two owner decisions given while planning:
1. "Bank Receipt Voucher" **replaces** "Bank Reconciliation Voucher". It keeps code `BRV`, so old BRV voucher numbers are unchanged, and the bank reconciliation screen keeps defaulting to it (it looks the type up by code `BRV`).
2. **All seven fixed types** (PR, RV, CR, RI, JV, PV, BRV) are locked: no rename, no delete. Legacy non-fixed types keep their current behaviour.

Execution: never commit (user rule). Each task's last step is "stop for review" instead. Confirm with the user before starting each next task. Paths are relative to the repo root `/mnt/work/office/survey`.

## Global Constraints

- Header field `transaction_entries.description` keeps its DB column and API key. Only the UI label changes to **Narration** (posters, search, statements and print all read `description`).
- The Narration textarea sits **below the Transaction Lines card**, above the action buttons.
- Line columns, in order: Type, Sub Type, Budget Code, General Ledger, **Description**, [**Cheque Number** — Payment and Bank Receipt only], Debit Amount, Credit Amount, Actions. (Interpretation: the user listed Description twice. It is one column on all three forms, and Cheque Number is added on PV/BRV.)
- New DB columns: `transactions.description` string(255) nullable, `transactions.cheque_number` string(50) nullable, both after `general_ledger`.
- Slugs: `journal-voucher`, `payment-voucher`, `bank-receipt-voucher`. Codes are unchanged: `JV`, `PV`, `BRV`.
- Front-end paths: `/accounting/vouchers/journal`, `/accounting/vouchers/payment`, `/accounting/vouchers/bank-receipt`. The old `/accounting/transactions/create` redirects to the journal path and keeps the query (`?id=`).
- Menu labels exactly: group `Create Voucher`; children `Journal Voucher`, `Payment Voucher`, `Bank Receipt Voucher`. Group visible when `can('view accounting')`. It sits directly after the Accounting group, and `Create Transaction` is removed from Accounting.
- Error text for a locked type: `Fixed voucher types cannot be renamed or deleted.`
- Manual-type error text: `Choose a Journal, Payment or Bank Receipt voucher. Other voucher types are posted automatically.`
- Keep "PeoplePro" out of comments (user memory rule).
- Problems found in existing code go to the **TODO** section at the end. Don't fix them mid-task (user memory rule).

## Review Focus

1. **Editing an auto-posted or legacy voucher from Manage Transactions** (PR/RV/CR/RI, or a legacy `TX` type): Edit must open a form that shows the entry's own type name and loads read-only, not the Journal form claiming it's a JV. Pinned in Task 3 test `voucherFormPath falls back to journal for other slugs` plus the Task 4 title rule (`entry type name when editing`).
2. **System-posted Payment Vouchers** (deposit refund, credit-note refund via `RefundPaymentPoster` / `DepositVoucherPoster`) opened from the list: they route to the Payment form and stay locked because `source_type` is set. Pinned in Task 2 test `test_system_posted_payment_voucher_stays_locked`.
3. **A DB where someone already renamed BRV** (name ≠ "Bank Reconciliation Voucher"): the migration still renames by slug, and `down()` restores slug and old name. Pinned in Task 1 test `test_bank_receipt_migration_renames_by_slug_and_reverses`.
4. **Journal voucher saved with a stale cheque number** (user typed one on a PV form, then the same component instance was reused): the JV payload sends `cheque_number: null`. Pinned in Task 4 step (payload rule) and Task 3 test `bankColumns is false for journal`.
5. **Bank reconciliation "Create voucher"** still posts with type BRV after the slug rename (it looks up `code === 'BRV'`). Pinned in Task 2 test `test_bank_reconciliation_type_still_found_by_code`.

---

### Task 1: Backend schema — line columns and Bank Receipt type

**Files:**
- Create: `survey-api/database/migrations/2026_12_21_000004_add_description_and_cheque_number_to_transactions.php`
- Create: `survey-api/database/migrations/2026_12_21_000005_rename_bank_reconciliation_voucher_to_bank_receipt.php`
- Modify: `survey-api/app/Models/Account/TransactionType.php:23,33` (constant + TYPES entry)
- Modify: `survey-api/app/Models/Account/Transaction.php:15-23` (fillable)
- Test: `survey-api/tests/Feature/VoucherEntryTest.php` (new)

**Interfaces:**
- Produces: `TransactionType::BANK_RECEIPT_VOUCHER = 'bank-receipt-voucher'`. `TYPES[BANK_RECEIPT_VOUCHER] = ['Bank Receipt Voucher', 'BRV', false]`. The `BANK_RECONCILIATION_VOUCHER` constant is removed (only referenced in this model). `Transaction` fillable gains `description` and `cheque_number`.

- [ ] **Step 1: Create the test harness and failing tests**

`VoucherEntryTest` copies the in-memory SQLite `setUp` from `BankReconciliationTest` (users table, permission tables, the accounting migration list). It adds `2026_10_07_040000_create_fiscal_years_table.php`, `2026_10_07_050000_allow_nullable_fiscal_year_fields.php`, `2026_12_11_000001_link_transaction_entries_to_policies.php`, `2026_12_11_000005_seed_policy_voucher_transaction_types.php`, `2026_12_11_000009_add_fiscal_year_to_transaction_entries.php`, `2026_12_11_000011_add_client_and_source_to_transaction_entries.php`, and the two new migrations. If a migration needs a table the harness lacks (e.g. `policies`), create a minimal stub in `setUp`, as the users table is done. Seed one `FiscalYear` covering 2026-01-01..2026-12-31. Grant `view/create/edit/delete accounting`.

```php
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

public function test_transactions_have_description_and_cheque_number_columns(): void
{
    $this->assertTrue(Schema::hasColumns('transactions', ['description', 'cheque_number']));
}
```

- [ ] **Step 2: Run** `cd survey-api && php artisan test tests/Feature/VoucherEntryTest.php`. Expected: FAIL (migration files missing).

- [ ] **Step 3: Write migration `..._000004`**: `up()` adds `description` string(255) nullable and `cheque_number` string(50) nullable after `general_ledger`; `down()` drops both.

- [ ] **Step 4: Write migration `..._000005`**, modelled on `2026_12_11_000012_rename_client_deposit_heads_to_customer.php`. `up()`: on `transaction_types` where `slug = 'bank-reconciliation-voucher'`, set `slug = 'bank-receipt-voucher'`, `name = 'Bank Receipt Voucher'`, `updated_at`. If another row already has name `Bank Receipt Voucher`, update only the slug. `down()` reverses it: slug back, name `Bank Reconciliation Voucher` under the same name-taken guard. Match by slug, never by name (Review Focus 3).

- [ ] **Step 5: Update the model constant, the TYPES entry and `Transaction::$fillable`** as in Interfaces.

- [ ] **Step 6: Run** the test file again. Expected: PASS. Also `grep -rn "BANK_RECONCILIATION_VOUCHER" survey-api/app survey-api/tests` → no hits.

- [ ] **Step 7: Stop for review.** No commit.

---

### Task 2: Backend API — line fields, manual-type message, type lock

**Files:**
- Modify: `survey-api/app/Http/Controllers/Api/TransactionEntryController.php` (`validatedData` ~205, `validatedTransactions` ~240, `manualType` ~313, `index` search ~58)
- Modify: `survey-api/app/Http/Controllers/Api/TransactionTypeController.php` (`update` ~51)
- Test: `survey-api/tests/Feature/VoucherEntryTest.php`

**Interfaces:**
- Consumes: Task 1 columns and `TransactionType::BANK_RECEIPT_VOUCHER`.
- Produces: `POST/PUT /api/transaction-entries` accept `transactions.*.description` (nullable string max 255) and `transactions.*.cheque_number` (nullable string max 50). They are trimmed (empty → null) and returned on each `transactions[]` item of the response. `PUT /api/transaction-types/{id}` returns 422 `{errors: {name: ['Fixed voucher types cannot be renamed or deleted.']}}` when `is_system`.

- [ ] **Step 1: Add failing tests**

```php
public function test_line_description_and_cheque_number_are_saved(): void
{
    $pv = TransactionType::where('slug', TransactionType::PAYMENT_VOUCHER)->firstOrFail();
    $this->postJson('/api/transaction-entries', $this->payload($pv, [
        ['debit_amount' => '50.00', 'description' => '  Office rent  ', 'cheque_number' => 'CHQ-77'],
        ['credit_amount' => '50.00', 'description' => '', 'cheque_number' => null],
    ]))->assertCreated()
        ->assertJsonPath('transactions.0.description', 'Office rent')
        ->assertJsonPath('transactions.0.cheque_number', 'CHQ-77')
        ->assertJsonPath('transactions.1.description', null);
}

public function test_cheque_number_longer_than_50_is_rejected(): void  // 51 chars → 422 on transactions.0.cheque_number

public function test_auto_type_is_rejected_with_bank_receipt_message(): void
{
    $pr = TransactionType::where('slug', TransactionType::PREMIUM_VOUCHER)->firstOrFail();
    $this->postJson('/api/transaction-entries', $this->payload($pr, [/* balanced 2 lines */]))
        ->assertUnprocessable()
        ->assertJsonPath('errors.transaction_type_id.0', 'Choose a Journal, Payment or Bank Receipt voucher. Other voucher types are posted automatically.');
}

public function test_fixed_types_cannot_be_renamed(): void
{
    foreach (array_keys(TransactionType::TYPES) as $slug) {
        $type = TransactionType::where('slug', $slug)->firstOrFail();
        $this->putJson("/api/transaction-types/{$type->id}", ['name' => 'Anything'])
            ->assertUnprocessable()->assertJsonPath('errors.name.0', 'Fixed voucher types cannot be renamed or deleted.');
        $this->assertNotSame('Anything', $type->fresh()->name);
    }
}

public function test_fixed_types_cannot_be_deleted(): void  // DELETE each fixed type → 422, row not soft-deleted

public function test_system_posted_payment_voucher_stays_locked(): void
{
    // TransactionEntry::create with PV type, source_type 'deposit_refund', source_id 1, plus 2 lines
    // PUT /api/transaction-entries/{id} with a valid payload → 422 on errors.transaction_entry
}

public function test_bank_reconciliation_type_still_found_by_code(): void
{
    $this->assertSame(TransactionType::BANK_RECEIPT_VOUCHER, TransactionType::where('code', 'BRV')->value('slug'));
    $this->getJson('/api/transaction-types?manual=1&per_page=500')->assertOk()
        ->assertJsonFragment(['code' => 'BRV', 'name' => 'Bank Receipt Voucher']);
}
```

`payload(TransactionType $type, array $lines): array` is a private helper. It builds vendor, date `2026-06-01`, and lines alternating two chart-of-account ids made in `setUp`, merging each `$lines[i]` over the base line.

- [ ] **Step 2: Run** the file. Expected: the new tests FAIL (fields dropped, old message, rename allowed).

- [ ] **Step 3: Implement**
  - `validatedData`: add the two rules from Interfaces.
  - `validatedTransactions`: add `'description' => trim((string) ($transaction['description'] ?? '')) ?: null` and the same for `cheque_number`.
  - `manualType`: use the message from Global Constraints. Change the docblock to `(JV, PV, BRV)` with "Bank Receipt".
  - `index` search: inside the existing `orWhereHas('transactions', …)`, also match `LOWER(COALESCE(description,''))` and `LOWER(COALESCE(cheque_number,''))`.
  - `TransactionTypeController::update`: first line `if ($transactionType->is_system) throw ValidationException::withMessages(['name' => 'Fixed voucher types cannot be renamed or deleted.']);`. Remove the now-dead `$transactionType->is_system ? … :` slug branch (non-system only). Use the same message in `destroy`.

- [ ] **Step 4: Run** `php artisan test tests/Feature/VoucherEntryTest.php`. Expected: PASS.

- [ ] **Step 5: Auto-voucher regression.** Run `php artisan test tests/Unit/PremiumVoucherBuilderTest.php tests/Unit/ReceiptVoucherBuilderTest.php tests/Unit/DepositVoucherLinesTest.php tests/Unit/RefundPaymentLinesTest.php tests/Unit/PremiumComponentExtractorTest.php`. Expected: same pass/fail counts as before the change (record the baseline before Step 3).

- [ ] **Step 6: Stop for review.** No commit.

---

### Task 3: Front-end voucher config, routes, tabs and menus

**Files:**
- Create: `survey-frontend/src/lib/voucherForms.js`
- Create: `survey-frontend/src/lib/voucherForms.test.js`
- Modify: `survey-frontend/src/router/index.js:372-377` (3 routes + redirect)
- Modify: `survey-frontend/src/layouts/Workspace.vue:179` (3 entries via a factory like `partyStatement`)
- Modify: `survey-frontend/src/lib/pageTabs.js:32` and `survey-frontend/src/lib/pageTabs.test.js:37`
- Modify: `survey-frontend/src/components/layout/Sidebar.vue:283-296`, `survey-frontend/src/layouts/AppLayout.vue:~515`, `survey-frontend/src/layouts/AppShell.vue:~744` (all three menu lists)

**Interfaces:**
- Produces (`lib/voucherForms.js`):
  - `export const VOUCHER_FORMS` — ordered object keyed by slug: `{ 'journal-voucher': { path: '/accounting/vouchers/journal', label: 'Journal Voucher', bankColumns: false }, 'payment-voucher': { path: '/accounting/vouchers/payment', label: 'Payment Voucher', bankColumns: true }, 'bank-receipt-voucher': { path: '/accounting/vouchers/bank-receipt', label: 'Bank Receipt Voucher', bankColumns: true } }`
  - `export function voucherForm(slug): { slug, path, label, bankColumns }` — unknown or empty slug → the journal config (with `slug: 'journal-voucher'`).
  - `export function voucherFormPath(slug): string` — `voucherForm(slug).path`.
- `Workspace.vue` factory: `const voucherPage = slug => () => h(VoucherForm, { voucherType: slug })`, where `VoucherForm = lazy(() => import('@/views/accounting/VoucherForm.vue'))`. Task 4 creates that file. Until then, temporarily point it at `TransactionCreate.vue`, which ignores the prop.

- [ ] **Step 1: Write failing tests** in `voucherForms.test.js` (`node:test`, `assert/strict`):
  - `three forms in menu order`: `Object.keys(VOUCHER_FORMS)` deep-equals `['journal-voucher','payment-voucher','bank-receipt-voucher']`
  - `bankColumns is false for journal`, `true for payment and bank receipt`
  - `voucherFormPath falls back to journal for other slugs`: `'premium-voucher'`, `undefined`, `''` → `'/accounting/vouchers/journal'`
  - In `pageTabs.test.js`, replace line 37 with: `pageTabFor({ path: '/accounting/vouchers/payment', query: { id: '3' } }).id === '/accounting/vouchers/payment'`, and `.label` of `/accounting/vouchers/bank-receipt` is `'Bank Receipt Voucher'`.

- [ ] **Step 2: Run** `cd survey-frontend && node --test src/lib/voucherForms.test.js src/lib/pageTabs.test.js`. Expected: FAIL.

- [ ] **Step 3: Implement `voucherForms.js`.** In `pageTabs.js`, replace the create entry with the three paths → labels from `VOUCHER_FORMS`.

- [ ] **Step 4: Router.** Add three routes (`component: Workspace`, `meta: { flushMain: true, auth: true, title: <label> }`). Replace the `/accounting/transactions/create` route with `{ path: '/accounting/transactions/create', redirect: to => ({ path: '/accounting/vouchers/journal', query: to.query }) }`. Workspace: add the three `pages` entries and remove the old create entry.

- [ ] **Step 5: Menus.** In each of the three menu lists, remove `Create Transaction` from Accounting. Push the new group right after Accounting (Sidebar: `addGroup('Create Voucher', PlusCircle, …)` inside `can('view accounting')`; AppLayout and AppShell: the same object inside their accounting condition). Children come from `Object.values(VOUCHER_FORMS)` with icons Journal `FileText`, Payment `ArrowUpCircle`, Bank Receipt `ArrowDownCircle` (add the lucide imports).

- [ ] **Step 6: Run** the two test files again. Expected: PASS. Also `grep -rn "Create Transaction\|transactions/create" survey-frontend/src` → only the router redirect remains.

- [ ] **Step 7: Stop for review.** No commit.

---

### Task 4: Voucher form component

**Files:**
- Rename: `survey-frontend/src/views/accounting/TransactionCreate.vue` → `survey-frontend/src/views/accounting/VoucherForm.vue` (`git mv`)
- Modify: `survey-frontend/src/layouts/Workspace.vue` (point the factory at `VoucherForm.vue`)

**Interfaces:**
- Consumes: `voucherForm(slug)` from Task 3. API fields from Task 2.
- Produces: `VoucherForm.vue` with prop `voucherType: { type: String, required: true }`.

- [ ] **Step 1: Fixed type.** `const config = computed(() => voucherForm(props.voucherType))`. After `loadLookups` (still `manual: 1`), set `form.transaction_type_id` to the id of the type whose `slug === config.value.slug`. If it's missing, set `formError = '<label> type is not set up.'` and disable Save. Remove the Transaction Type `AppSelect`. In its place show a read-only `AppInput` labelled `Voucher Type`, showing the selected or loaded type's name.

- [ ] **Step 2: Titles.** Create mode: `Create {config.label}`. Edit mode: `Edit {loaded entry's transaction_type.name}` (entry type name when editing, Review Focus 1). Subtitle: `Enter a {config.label.toLowerCase()} with balanced debit and credit lines.`

- [ ] **Step 3: Narration.** Remove the Description textarea from the details card. Add `<AppCard title="Narration">` between the Transaction Lines card and the buttons, with the same `v-model="form.description"` textarea (rows 3), label `Narration`, same disabled rule.

- [ ] **Step 4: Line columns.** `blankRow()` / `cloneRow()` gain `description` and `cheque_number` (from `transaction.description` / `transaction.cheque_number`, default `''`). Add a `<th>`/`<td>` `Description` (text input, placeholder `Description`) after General Ledger. Add `Cheque Number` (text input, `maxlength="50"`) after it, with `v-if="config.bankColumns"` on both th and td. Raise the table `min-w` to `1360px` when `bankColumns`.

- [ ] **Step 5: Payload.** Each line sends `description: row.description?.trim() || null` and `cheque_number: config.value.bankColumns ? (row.cheque_number?.trim() || null) : null` (Review Focus 4).

- [ ] **Step 6: Manual check.** `cd survey-frontend && npx vite build` succeeds. With the dev server, check each of the three menu items:
  - The title is right.
  - Voucher No. starts with `JV-` / `PV-` / `BRV-`.
  - Cheque Number shows only on PV/BRV.
  - Narration sits below the lines.
  - Saving a balanced PV with a cheque number succeeds, and reopening it via Manage Transactions shows the description and cheque number.

- [ ] **Step 7: Stop for review.** No commit.

---

### Task 5: Manage Transactions, Transaction Types page, bank reconciliation label

**Files:**
- Modify: `survey-frontend/src/views/accounting/TransactionIndex.vue` (lines ~38, 183, 299, 354-364, 381-388, 441)
- Modify: `survey-frontend/src/views/accounting/TransactionTypes.vue:84-87`

**Interfaces:**
- Consumes: `voucherFormPath(slug)` (Task 3). Entry JSON `transaction_type.slug` (already loaded as `transactionType:id,name,slug,code`). Line fields from Task 2.

- [ ] **Step 1: TransactionIndex.**
  - The header `description` column label, the details-modal heading and the print `<strong>Description:</strong>` become `Narration`.
  - The search placeholder replaces `description` with `narration, cheque no`.
  - The line detail columns gain `{ key: 'description', label: 'Description' }` and `{ key: 'cheque_number', label: 'Cheque Number' }` after General Ledger (mapped `|| '-'`), plus the same two cells in the print table.
  - `goToCreate` → `voucherFormPath('journal-voucher')`.
  - `goToEdit(row)` → `{ path: voucherFormPath(row.transaction_type?.slug), query: { id: row.id } }`.

- [ ] **Step 2: TransactionTypes.** Show the Edit button only when `!row.is_system` (Delete already is).

- [ ] **Step 3: Manual check.**
  - Edit on a PR voucher opens the Journal path, read-only, titled `Edit Premium Voucher`.
  - Edit on a PV opens the Payment form.
  - Fixed types on the Transaction Types page have no Edit or Delete buttons.
  - Bank Reconciliation → Create voucher defaults to `BRV - Bank Receipt Voucher`.

- [ ] **Step 4: Stop for review.** No commit.

---

## Auto-voucher impact (checked while planning)

| Source | Poster | Type used | Affected? |
|---|---|---|---|
| Underwriting tax invoice | `PremiumVoucherPoster` → `PremiumVoucherBuilder` | `PREMIUM_VOUCHER` (PR) | No. Different slug. Lines don't set the new columns (null). |
| Premium collection | `ReceiptVoucherPoster` → `ReceiptVoucherBuilder` | `RECEIPT_VOUCHER` (RV) | No. The cheque number stays in the line narration (`general_ledger`). |
| Deposit receive / refund | `DepositVoucherPoster` | RV / `PAYMENT_VOUCHER` (PV) | Slug unchanged, so posting still works. Refund PVs show under the Payment form but stay locked (`source_type`). |
| Credit note refund | `RefundPaymentPoster` | `PAYMENT_VOUCHER` (PV) | Same as the deposit refund. |
| Bank reconciliation "Create voucher" | `BankReconciliationController` → `/api/transaction-entries` | looked up by code `BRV` | No. The code is kept, and the label now reads Bank Receipt Voucher. |

None of the posters reference `BANK_RECONCILIATION_VOUCHER`. `VoucherLine::toTransactionAttributes()` leaves the new columns null. Task 2 Step 5 re-runs the poster unit tests as a guard.

Possible follow-up (not in scope): let `ReceiptVoucherBuilder`, `DepositVoucherPoster` and `RefundPaymentPoster` fill `cheque_number` on the bank line instead of only putting it in the narration.

## TODO (existing issues found, not fixed here)

- ~~`TransactionTypeController::ensureSlugNotReserved` references `TransactionType::SYSTEM_TYPES`, which doesn't exist (the constant is `TYPES`). Renaming a legacy non-fixed type currently throws a fatal error.~~ Fixed 2026-12-03 (`SYSTEM_TYPES` → `TYPES`).
- ~~`tests/Feature/BankReconciliationTest.php`: 9 of 15 tests fail today. Its `setUp` creates a non-fixed `journal` type, which `TransactionEntryController::manualType` rejects (422 "Choose a Journal, Payment or Bank Reconciliation voucher…"). `test_mapping_rejects_duplicate_non_asset_and_wrong_opening_balance` also fails on a missing `bank_name`.~~ Fixed 2026-12-03.
- Menu lists are duplicated in `Sidebar.vue`, `AppLayout.vue` and `AppShell.vue`, and they already differ (AppShell lacks the statements). `AppLayout` renders `Sidebar.vue`, so its own and AppShell's lists may be dead code. Worth checking.
- `node --test survey-frontend/src/lib/*.test.js`: 5 files fail before and after this work (`formulaEval`, `missingClassFields`, `policyPremiumSummary`, `scheduleLanguage`, `warrantyTemplateText`). They likely rely on Vite aliases or vitest and don't run under plain `node --test`.
- `POST /api/subs-check` returns 500 on every page load in the dev environment (seen while checking the voucher forms).
- ~~`BankReconciliationTest` setUp doesn't run `2026_12_21_000004_add_description_and_cheque_number_to_transactions.php`. Once its `journal` type issue is fixed, its voucher saves will fail on the missing columns; add the migration to its list then.~~ Fixed 2026-12-03.
