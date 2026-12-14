# Ledger Report Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A **Ledger Report** under Accounting that replaces the removed Customer and Agent statements. You pick an account type, a sub type or a single ledger (chart of accounts head) and a period. The report shows each ledger's opening balance, every line with a running balance, totals and the closing balance, plus a total per sub type.

**Architecture:**
- **Server:** a `LedgerReport` service builds the report from `transactions` joined to `transaction_entries` and the account chain (type, sub type, head). `LedgerReportController@show` exposes it as `GET /api/accounting/ledger-report`. The grouping and running-balance logic copies what `PartyStatementController` does today, but works by ledger instead of by party, and also excludes soft-deleted lines.
- **Frontend:** one page, `views/accounting/LedgerReport.vue`, opens as a workspace tab. Filters sit at the top, then one section per ledger, with Print and Excel export.

**Tech Stack:** Laravel 12 / PHP 8.4, PHPUnit on the in-memory SQLite harness used by `tests/Feature/VoucherEntryTest.php`. Vue 3 `<script setup>`, `node --test` for `src/lib/*.test.js`, `printHtml`, and `AppTable` export.

**Spec:** the user's request (2026-12-03): "remove customer statement and agent statement as we require report per accounting subtype, coa". The decisions under Global Constraints marked *(proposed)* need the owner's confirmation before Task 1.

Execution: never commit (user rule). Confirm with the user before starting each task. Paths are relative to the repo root.

## Global Constraints

- **Lines counted:** only lines on vouchers that aren't deleted (`transaction_entries.deleted_at IS NULL`) and that aren't deleted themselves (`transactions.deleted_at IS NULL`). Updating a voucher soft-deletes its old lines, so skipping the line check double-counts edited vouchers.
- **Balance sign:** debit minus credit, shown as an absolute amount with `Dr` or `Cr` (`1,250.00 Dr`). Zero shows as `0.00`.
- **Period** *(proposed)*: choose a fiscal year (default: the year covering today) or a custom From/To date range. Opening balance = all lines before From. Lines = From ≤ date ≤ To.
- **Scope filter** *(proposed)*: Account Type, Sub Type and Ledger are each optional but narrow one another. At least one of them is required, so the report never loads every line in the books at once.
- **Ledgers with nothing to show** *(proposed)*: a ledger with no lines in the period and a zero opening balance is left out.
- **Line columns:** Date, Voucher No., Voucher Type, Particulars (`transactions.general_ledger`), Description (`transactions.description`), Cheque No., Narration (`transaction_entries.description`), Debit, Credit, Balance.
- **Clicking a voucher number** opens that voucher through `voucherFormPath(slug)`, the same as Edit in Manage Transactions.
- **Party column** *(proposed)*: on lines tagged with a party (`party_type`/`party_id`), show the customer or agent name. This keeps what the removed statements gave you for control accounts such as Premium Receivable and Agent Payable.
- **Permissions:** the `view accounting` permission, the same as Manage Transactions.
- Keep "PeoplePro" out of comments. Existing problems go in the TODO section, not fixed mid-task.

## Review Focus

1. **An edited voucher** must count once: only its current lines, not its soft-deleted ones. Pinned by `test_soft_deleted_lines_are_not_counted`.
2. **A deleted voucher** must not appear in lines or balances. Pinned by `test_deleted_voucher_is_excluded`.
3. **Lines dated before From** go into the opening balance, never into the lines. A line dated exactly on From is a line, not opening. Pinned by `test_opening_balance_and_period_boundaries`.
4. **The running balance order** must be stable when several lines share a date: date, then voucher id, then line id. Pinned in the same test.
5. **A sub type with 200+ ledgers, or a busy ledger:** one query, grouped in PHP, with no per-ledger queries. Checked by reading the code in review: the service makes exactly two queries, one for the period lines and one for the opening sums.

---

### Task 1: Ledger report service and API

**Files:**
- Create: `survey-api/app/Services/Accounting/LedgerReport.php`
- Create: `survey-api/app/Http/Controllers/Api/LedgerReportController.php`
- Modify: `survey-api/routes/api.php`: add `Route::get('/accounting/ledger-report', [LedgerReportController::class, 'show'])` inside the `view accounting` group, next to the statement routes (~line 347).
- Create: `survey-api/tests/Support/AccountingTestDatabase.php`: a trait holding `VoucherEntryTest`'s SQLite `setUp` body as `setUpAccountingDatabase(): void`.
- Modify: `survey-api/tests/Feature/VoucherEntryTest.php`: use the trait. Its own tests must stay unchanged and green.
- Create: `survey-api/tests/Feature/LedgerReportTest.php`

**Interfaces:**
- Produces: `GET /api/accounting/ledger-report?account_type_id=&account_sub_type_id=&chart_of_account_id=&fiscal_year_id=&date_from=&date_to=`
  - Validation: each id is nullable and must exist. `date_from` and `date_to` are nullable `Y-m-d`. At least one of the three scope ids is required (422 on `scope`: "Pick an account type, sub type or ledger."). When no dates are sent, the period is the fiscal year (or the year covering today).
  - Response: `{ from, to, fiscal_year: {id, fiscal_year}|null, sub_types: [{ id, code, name, account_type, opening_balance, total_debit, total_credit, closing_balance, ledgers: [{ chart_of_account_id, code, account_name, opening_balance, total_debit, total_credit, closing_balance, lines: [{ id, entry_id, date, voucher_no, voucher_type, voucher_slug, particulars, description, cheque_number, narration, party, debit, credit, balance }] }] }] }`
  - Sub types are ordered by code and ledgers by code. Amounts are floats rounded to 2 decimal places; balances are signed (Dr positive).
- `LedgerReport::build(array $scope, string $from, string $to): array` returns the `sub_types` array above.

- [ ] **Step 1: Extract the harness trait** and switch `VoucherEntryTest` to it. Run `php artisan test tests/Feature/VoucherEntryTest.php`. Expected: 14/14 still pass.
- [ ] **Step 2: Write the failing tests** in `LedgerReportTest`. Fixture: two sub types under Assets, a Bank ledger and a Cash ledger in sub type 1, an Expense ledger in sub type 2, and vouchers posted through `POST /api/transaction-entries`.
  - `test_opening_balance_and_period_boundaries`: lines on 2026-03-31 (opening) and on 2026-04-01 and 2026-04-01 (in period). With from=2026-04-01, the opening comes from the March line only, the two April lines are in date/voucher/line order, and the running balance is checked.
  - `test_soft_deleted_lines_are_not_counted`: create a voucher, update its amount through `PUT`. The ledger shows only the new amount.
  - `test_deleted_voucher_is_excluded`: `DELETE` a voucher. Its lines are absent and balances exclude it.
  - `test_sub_type_scope_groups_ledgers_and_totals`: scoping by sub type 1 returns Bank and Cash, and the sub type total equals the sum of its ledgers.
  - `test_ledger_without_activity_or_opening_is_omitted`
  - `test_scope_is_required`: no scope ids gives 422 on `scope`.
  - `test_line_fields`: particulars, description, cheque number, narration, voucher type and slug come through.
- [ ] **Step 3: Run** the test file. Expected: FAIL (404 on the route).
- [ ] **Step 4: Implement** `LedgerReport::build` with two queries:
  - Period lines: `t.deleted_at IS NULL`, `te.deleted_at IS NULL`, the scope filter through joins to `chart_of_accounts`, `account_sub_types` and `account_types`, and `te.transaction_date BETWEEN from AND to`, ordered by date, `te.id`, `t.id`.
  - Opening sums: `SUM(debit) - SUM(credit)` grouped by `chart_of_account_id` for `date < from`.
  - Party name: left join `clients` when `party_type = Client::class`, `users` when `User::class`.
  - Then implement the controller and the route.
- [ ] **Step 5: Run** the test file. Expected: PASS. Also run `VoucherEntryTest` and `BankReconciliationTest`: all pass.
- [ ] **Step 6: Stop for review.** No commit.

---

### Task 2: Ledger Report page

**Files:**
- Create: `survey-frontend/src/lib/ledgerReport.js` and `survey-frontend/src/lib/ledgerReport.test.js`
- Create: `survey-frontend/src/views/accounting/LedgerReport.vue`
- Modify: the three menu lists (`components/layout/Sidebar.vue`, `layouts/AppLayout.vue`, `layouts/AppShell.vue`): add `{ label: 'Ledger Report', icon: BookOpen, path: '/accounting/ledger-report' }` after Manage Transactions.
- Modify: `router/index.js`, `layouts/Workspace.vue` (`pages` map) and `lib/pageTabs.js` (label `Ledger Report`).

**Interfaces:**
- Consumes: the Task 1 API, `voucherFormPath` (`lib/voucherForms.js`), and `ledgerOption` (`lib/ledgers.js`).
- Produces (`lib/ledgerReport.js`):
  - `formatBalance(value: number): string`: `1250` gives `'1,250.00 Dr'`, `-80.5` gives `'80.50 Cr'`, `0` gives `'0.00'`.
  - `ledgerReportRows(report): Array<row>`: flattens the report for the Excel export into one row per line, with an opening row and a closing row per ledger.

- [ ] **Step 1: Write the failing tests** for `formatBalance` (the three values above and `-0.004` → `'0.00'`) and for `ledgerReportRows` (order: opening, lines, closing; each row carries the ledger code and name).
- [ ] **Step 2: Run** `node --test src/lib/ledgerReport.test.js`. Expected: FAIL (module missing).
- [ ] **Step 3: Implement** `lib/ledgerReport.js`. Expected: PASS.
- [ ] **Step 4: Build the page.**
  - Filters: Account Type, Sub Type (filtered by the type), and Ledger (searchable, filtered by the sub type, labelled with `ledgerOption`). Fiscal Year, defaulting to the one covering today, or From/To dates. A Show button.
  - Results: one card per sub type with its totals. Inside it, one table per ledger, with an Opening row, the lines, and a Closing row with the Debit and Credit totals.
  - Clicking a voucher number opens `voucherFormPath(line.voucher_slug)?id=<entry_id>`.
  - Print uses `printHtml` with the same layout. Excel uses `ledgerReportRows` and the existing export helper used by `AppTable`.
  - Compact layout with no card headings, matching the voucher forms.
- [ ] **Step 5: Menu, route and tab.** Run `npx vite build`. Expected: success.
- [ ] **Step 6: Browser check** on the dev data:
  - The Bank A/C ledger for 2083-084 shows the RV cash and cheque lines and the test JV credit of 100, and the closing balance equals Dr minus Cr.
  - Scoping by sub type "Other Insurance Income" shows A13.02 with the rounding line and the test JV debit.
- [ ] **Step 7: Stop for review.** No commit.

## Open questions for the owner (before Task 1)

1. **Period:** fiscal year by default, with an optional From/To range. Is that right?
2. **Scope:** should "all ledgers" be allowed, i.e. no scope picked? That would be close to a full general ledger dump, and slow on a large dataset.
3. **Party column:** keep the customer or agent name on control-account lines?
4. **Ledgers with no activity:** hide ledgers with no activity and a zero opening balance?

## TODO (existing issues found, not fixed here)

- `PartyStatementController::partyLines` doesn't filter `transactions.deleted_at`, so edited vouchers count twice in its balances. It's no longer in the menu (removed 2026-12-03). Fix it, or delete it once the Ledger Report replaces it.
- Workspace tabs saved with `/accounting/client-statement` or `/accounting/agent-statement` will show a blank page after the menu removal. Alias them to `/accounting/ledger-report` in `pageTabs.js` in Task 2.
