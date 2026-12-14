# Ledger Report Tree Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** `/accounting/ledger-report` shows the old system's filters and an Opening / Period / Closing account tree, with voucher-wise or date-wise drill-down per ledger.

**Architecture:** A new tree endpoint aggregates one conditional-sum query into Type → Sub Type → Ledger. The existing endpoint serves the drill-down and gains the Branch and Voucher Type filters. The page flattens the tree into `AppTable` rows; date-wise summary is computed in the browser.

**Tech Stack:** Laravel 12, PHPUnit (`AccountingTestDatabase`), Vue 3 `<script setup>`, `node --test`, `AppTable`.

**Spec:** `docs/superpowers/specs/2026-12-04-ledger-report-tree-design.md`

## Global Constraints

- Never commit. Confirm with the user before starting each task.
- Deleted vouchers and soft-deleted lines never count.
- `view accounting` permission only, including the Branch list.
- Voucher Type narrows opening, period and closing alike. Branch matches the voucher's policy; vouchers without a policy show only under All.
- `AppTable` changes are optional; pages that don't use them render as before.
- Keep "PeoplePro" out of comments. Existing problems go in the TODO section.

## Review Focus

1. Changing a filter after View, then opening a ledger: the drill-down uses the filters that were viewed, not the edited ones (Task 4, browser check).
2. Amounts such as 0.10 + 0.20 in parent rows: no float residue (Task 1 test).
3. A ledger whose opening nets to zero with no period lines: omitted, and so are parents left empty (Task 1 test).
4. Tree order: `AppTable` sorts by `id` by default, which would scramble the tree; the page passes `sort-direction=""` (Task 4, browser check).
5. Date from after Date to: a readable 422 message, not an empty tree (Task 1 test).

---

### Task 1: Tree API, Branch and Voucher Type filters

**Files:**
- Modify: `survey-api/app/Services/Accounting/LedgerReport.php`, `app/Http/Controllers/Api/LedgerReportController.php`, `routes/api.php` (`view accounting` group, beside `/accounting/ledger-report`)
- The `policies` and `branches` test tables are set up in `LedgerReportTest` itself (`CommissionPaymentTest` creates its own).
- Test: `survey-api/tests/Feature/LedgerReportTest.php`

**Interfaces (produces):**
- `GET /api/accounting/ledger-report/tree?fiscal_year_id&date_from&date_to&account_type_id&account_sub_type_id&chart_of_account_id&branch_id&transaction_type_id`. No scope required. Returns `{from, to, fiscal_year, types: [{id, name, A, sub_types: [{id, code, name, A, ledgers: [{chart_of_account_id, code, account_name, A}]}]}], total: {A}}`, where `A` is the six keys `opening_debit, opening_credit, period_debit, period_credit, closing_debit, closing_credit`.
- `GET /api/accounting/ledger-report` also accepts `branch_id`, `transaction_type_id`; response unchanged.
- `GET /api/accounting/ledger-report/branches` → `[{id, branch_name_english, branch_code}]`, all branches including disabled (old vouchers still belong to them).
- `LedgerReport::tree(array $scope, string $from, string $to): array` returns `{types, total}`; `$scope` may carry `branch_id`, `transaction_type_id`.

- [x] **Step 1: Write failing tests**
  - `test_tree_nets_each_ledger_and_adds_parents_by_column`: post 100 Dr Bank / Cr Cash on 2026-03-31, then 30 Dr Rent / Cr Bank on 2026-04-10; range April. Bank: opening 100/0, period 0/30, closing 70/0. Cash: opening 0/100, period 0/0, closing 0/100. "Cash and bank" sub type: opening 100/100, period 0/30, closing 70/100. `total`: opening 100/100, period 30/30, closing 100/100. Types ordered by id, sub types and ledgers by code.
  - `test_tree_has_no_float_residue`: 0.10 and 0.20 to Bank from Cash gives `period_debit` exactly `0.3`.
  - `test_tree_omits_empty_ledgers_and_parents`: 5 Dr Bank / Cr Cash and the reverse, both before the range: `types === []`, totals all 0.
  - `test_tree_excludes_deleted_and_replaced_lines`: after a `PUT` from 40 to 60 and a deleted second voucher, Bank closing_debit is 60.
  - `test_voucher_type_filter_narrows_opening_period_and_closing` (tree and show).
  - `test_branch_filter_uses_policy_branch`: set `policy_id` on one voucher (policy with `branch_id` 1); `branch_id=1` counts only it, no branch counts both (tree and show).
  - `test_tree_rejects_reversed_dates`: 422 on `date_to`.
  - `test_branches_list`: returns an enabled and a disabled branch.
- [x] **Step 2:** `php artisan test tests/Feature/LedgerReportTest.php`. Expected: new tests FAIL, old ones pass.
- [x] **Step 3: Implement.** Branch and type filters go in `lines()` (`whereExists` on `policies` by `te.policy_id`; `te.transaction_type_id`). `tree()` groups by ledger with `SUM(CASE WHEN te.transaction_date < ? ...)` for opening net, period debit and period credit, limited to `<= $to`. Controller shares validation and period resolution between `show` and `tree`; `show` keeps its scope requirement.
- [x] **Step 4:** Run the file and `VoucherEntryTest`. Expected: all PASS.
- [x] **Step 5:** Stop for review.

### Task 2: Grouped header in AppTable

**Files:**
- Create: `survey-frontend/src/lib/tableHeader.js`, `tableHeader.test.js`
- Modify: `survey-frontend/src/components/ui/AppTable.vue`

**Interfaces (produces):** a column may set `group: string`; adjacent columns with the same group share a top header cell.
`headerRows(columns): Array<Array<{key, label, column|null, colspan, rowspan}>>`: one row when no column has a group, else two.

- [x] **Step 1: Write failing tests:** no groups → one row, all spans 1; `[particulars, od(group Opening), oc(group Opening)]` → top `[particulars rowspan 2, Opening colspan 2]`, bottom `[od, oc]`; the same group name separated by another column gives two top cells.
- [x] **Step 2:** `node --test src/lib/tableHeader.test.js`. Expected: FAIL.
- [x] **Step 3: Implement** `headerRows`, then render `thead` from it, keeping the `header-<key>` slot and sort behaviour on column cells. Group cells are centred and not sortable. With two rows, stickiness moves to `thead` so the rows don't overlap. Pinned columns are not supported together with groups; note it in a comment.
- [x] **Step 4:** Tests PASS; `npx vite build` succeeds; one existing table page (Manage Transactions) looks as before.
- [x] **Step 5:** Stop for review.

### Task 3: Tree and summary helpers

**Files:**
- Modify: `survey-frontend/src/lib/ledgerReport.js`, `ledgerReport.test.js`

**Interfaces (consumes** Task 1 response**; produces):**
- `treeRows(report, collapsed = new Set()): Array<{id, level: 0|1|2, label, expandable, expanded, chart_of_account_id|null, ...A}>`; ids `t<id>`, `s<id>`, `l<id>`; ledger label `code - account_name`; children of a collapsed id are left out.
- `treeColumns(showOpening: boolean): column[]`: `label` (Particulars) then DR / CR pairs grouped `Opening Balance`, `As of Period`, `Closing Balance`; all `sortable: false`; opening pair absent when false.
- `summarizeByDate(lines): Array<{date, debit, credit, balance}>`: sums per date to 2 decimals; balance is that date's last line balance.
- `accountScope(value: string): object`: `'type:1'` → `{account_type_id: 1}`, `'sub:2'` → `{account_sub_type_id: 2}`, `'ledger:3'` → `{chart_of_account_id: 3}`, `''` → `{}`.

- [x] **Step 1: Write failing tests** for each behaviour above, including: collapsing `t1` leaves one row; collapsing `s2` keeps its type and itself; two lines on one date (10 Dr balance 10, 4 Cr balance 6) give `{debit: 10, credit: 4, balance: 6}`.
- [x] **Step 2:** `node --test src/lib/ledgerReport.test.js`. Expected: FAIL.
- [x] **Step 3: Implement.** Keep `formatBalance`, `formatAmount`, `ledgerReportRows`.
- [x] **Step 4:** PASS.
- [x] **Step 5:** Stop for review.

### Task 4: Page

**Files:**
- Modify: `survey-frontend/src/views/accounting/LedgerReport.vue` (rewrite template and script)

**Interfaces:** consumes Tasks 1–3, `printHtml`, `exportExcel`, `voucherFormPath`.

- [x] **Step 1: Filters.** Fiscal Year, Date from, Date to, Account Name (`AppSelect`, types, sub types and ledgers, `type:` / `sub:` / `ledger:` values), Branch (`All` default), Voucher Type (`All` default, from `/api/transaction-types`), radios `Summary date wise` / `Detail voucher wise` (default Detail), checkbox `Show Opening Balance` (default on), `View`, Print, Excel.
- [x] **Step 2: Tree.** `AppTable` with `:paginate="false"`, `:show-search="false"`, `sort-direction=""`. The Particulars slot indents by level, with a toggle on expandable rows and a link on ledger rows. Rows start expanded. A bold `Total` row ends the table. Zero shows `0.00`.
- [x] **Step 3: Drill-down.** Clicking a ledger loads the show endpoint with the viewed filters (a snapshot taken at View) and swaps the tree for an `AppTable`, with Back (no reload). Detail: the current columns, voucher no. opens the voucher. Summary: Date, Debit, Credit, Balance. Opening row (hidden when Show Opening Balance is off) and Closing row. The radio and checkbox apply without refetching.
- [x] **Step 4: Print and Excel** output what is on screen (tree as currently expanded, or the open ledger), indenting tree labels, with the two-level headings flattened to e.g. `Opening Balance DR`.
- [x] **Step 5:** `npx vite build` succeeds; `node --test src/lib/ledgerReport.test.js src/lib/tableHeader.test.js` passes.
- [x] **Step 6: Browser check** on dev data: totals DR equals CR in all three pairs with no filters; Bank A/C closing in the tree equals its drill-down closing; tree order is Type → Sub Type → Ledger; change Branch without pressing View, then open a ledger: figures still match the tree; collapse, Back, Print and Excel work.
- [x] **Step 7:** Stop for review.

## TODO (existing issues, not fixed here)

- `PartyStatementController` double-counts edited vouchers; its routes are still live.
- Manual vouchers can't tag a party.
