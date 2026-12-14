# Nested Ledger Groups Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ledger groups nest to any depth, the ledger report follows the nesting, and a new Ledger Group Summary page reports opening, period and closing balances.

**Architecture:** `account_sub_types` gains a parent. `LedgerReport::tree` builds a recursive node tree used by both reports; the frontend flattens it recursively into `AppTable` rows.

**Tech Stack:** Laravel 12, PHPUnit, Vue 3, `node --test`, `AppTable`.

**Spec:** `docs/superpowers/specs/2026-12-04-ledger-groups-design.md`

## Global Constraints

- Never commit. Confirm with the user before each task.
- Database and API names stay (`account_sub_types`); screens say "Ledger Group".
- Ledgers, vouchers, head mappings and posting are unchanged. Existing groups get no parent.
- Deleted vouchers and replaced lines never count; branch users see only their branch.
- Keep "PeoplePro" out of comments. Existing problems go in the TODO section.

## Review Focus

1. A parent cycle already in the data must not loop forever (Task 1: rejected on save; Task 2: tree walk tracks visited ids).
2. A soft-deleted parent group: its ledgers must still appear and be totalled, with the child shown at top level (Task 2 test).
3. Hiding zero rows must not change any group total or Grand Total (Task 2 test).
4. Moving a group that holds a bank ledger under a non-asset parent: rejected, nothing changed (Task 1 test).
5. Ten or more levels, long names: indentation stays readable in screen and print (Task 3 browser check).

---

### Task 1: Group hierarchy and ordering

**Files:**
- Create: migration `survey-api/database/migrations/<date>_add_hierarchy_to_account_groups.php`
- Modify: `app/Models/Account/AccountSubType.php`, `ChartOfAccount.php`, `app/Http/Controllers/Api/AccountSubTypeController.php`, `ChartOfAccountController.php`
- Test: `tests/Feature/LedgerGroupTest.php` (uses `AccountingTestDatabase`)

**Interfaces (produces):**
- Columns: `account_sub_types.parent_id` (nullable FK to itself), `account_sub_types.sort_order`, `chart_of_accounts.sort_order` (nullable unsigned integers).
- `AccountSubType::parent()`, `children()`, `static descendantIds(int $id): array` (includes `$id`).
- Sub type API accepts `parent_id`, `sort_order` and returns them with `parent:id,code,name`; ledger API accepts `sort_order`.

- [x] **Step 1: Failing tests:** child saved under a parent of the same type; different type → 422 on `parent_id`; self or descendant as parent → 422; moving a top group to another type moves all descendants; moving a bank ledger's ancestor out of Assets → 422 and nothing changed; deleting a group with children → 422; `descendantIds` returns three levels; `sort_order` saved on group and ledger.
- [x] **Step 2:** Run the file. Expected: FAIL.
- [x] **Step 3: Implement.** Rules live in the model/controller, inside the existing transaction; descendants are re-saved one by one so the existing bank-ledger hooks apply.
- [ ] **Step 4:** New tests, `VoucherEntryTest`, `BankReconciliationTest`, `CommissionPaymentTest`, `LedgerReportTest` PASS. Run the migration on the dev database after asking.
- [ ] **Step 5:** Stop for review.

### Task 2: Nested tree in the API and ledger report

**Files:**
- Modify: `app/Services/Accounting/LedgerReport.php`, `LedgerReportController.php`, `tests/Feature/LedgerReportTest.php`
- Modify: `survey-frontend/src/lib/ledgerReport.js`, `ledgerReport.test.js`, `views/accounting/LedgerReport.vue`

**Interfaces (produces):**
- Tree: `{types: [{id, name, A, children: [Node]}], total: A}`; `Node` is `{kind:'group', id, code, name, A, children}` or `{kind:'ledger', chart_of_account_id, code, account_name, A}`; `A` as today. Siblings sort by `sort_order` (nulls last), then code.
- New params: `zero_balance` = `activity` (default, today's behaviour) | `hide_closed` | `all`; `fcy_only` boolean.
- `account_sub_type_id` includes descendants, in tree and lines.
- `treeRows(report, collapsed)` keeps its row shape; `level` is the true depth; ids `t<id>`, `s<id>`, `l<id>`.

- [x] **Step 1: Failing API tests:** three-level totals add by column; groups and ledgers interleave by `sort_order`; scoping a parent includes grandchildren; `hide_closed` drops a ledger that had activity but closes at zero while totals stay equal to the default; a group is dropped only when none of its children show; `all` lists unused ledgers, empty groups and types with zeros; `fcy_only` counts only ledgers whose bank account currency is not NPR; deleted parent leaves the child at top level.
- [x] **Step 2: Failing helper tests:** four levels flatten in order with levels 0–4; collapsing a middle group hides its whole subtree.
- [x] **Step 3:** Run both. Expected: FAIL.
- [x] **Step 4: Implement.** One amounts query as now, plus one query for all groups (and ledgers when `all`); assemble in PHP, no per-group queries. Update Account Name labels to "(group)".
- [x] **Step 5:** Tests PASS, `npx vite build` succeeds, browser check: existing totals unchanged on dev data.
- [x] **Step 6:** Stop for review.

### Task 3: Ledger Group Summary page

**Files:**
- Create: `views/accounting/LedgerGroupSummary.vue`, `composables/accounting/useLedgerDrill.js`, `components/accounting/LedgerTreeTable.vue`, `LedgerLinesTable.vue`
- Modify: `LedgerReport.vue` (use the shared parts), `router/index.js`, `layouts/Workspace.vue`, `lib/pageTabs.js`, and the three menus (`components/layout/Sidebar.vue`, `layouts/AppLayout.vue`, `layouts/AppShell.vue`)

**Interfaces:** consumes Task 2. Route `/accounting/group-summary`, label `Ledger Group Summary`, after Ledger Report.

- [x] **Step 1:** Move the tree table, lines table and drill-down loading out of `LedgerReport.vue` without changing behaviour; build and browser check.
- [x] **Step 2:** Page filters: From, To (current fiscal year), Branch, Account Name (groups only), `Do not show zero balance` (default on → `hide_closed`, off → `all`), `Show FCY Ledger Only`; View, Print, Excel; filters in the heading. Clicking a ledger shows its lines.
- [x] **Step 3:** Build and tests pass. Browser check: Grand Total matches the ledger report; both checkboxes; drill-down; Print and Excel; deep nesting stays readable.
- [x] **Step 4:** Stop for review.

### Task 4: Setup screens

**Files:** `views/accounting/SubTypes.vue`, `ChartOfAccount.vue`, `VoucherForm.vue` (labels only), menus, `lib/pageTabs.js`, `router/index.js` titles.

- [x] **Step 1:** "Sub Type" wording becomes "Ledger Group". Group form gains Parent Group (same account type, excluding itself and descendants) and Order; list shows Parent. Ledger form gains Order.
- [x] **Step 2:** Build passes; browser check: create a child group, see it nested in both reports, then remove it (ask before writing to dev data).
- [x] **Step 3:** Stop for review.

## TODO (existing issues, not fixed here)

- Chart of accounts import knows nothing of parents; handle with the client's chart import.
- Dashboard and balance sheet do not nest groups.
