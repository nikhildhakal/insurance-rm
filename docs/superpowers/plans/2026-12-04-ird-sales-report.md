# IRD VAT Sales Report Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** One "IRD VAT Sales Report" page listing tax invoices, credit notes, or both in a single table with the fields IRD Nepal requires, filtered by fiscal year, branch, bill type, policy type, person, Nepali month and date, and exportable to Excel.

**Architecture:** One migration adds IRD sync and creator columns to `tax_invoices` and `policy_documents` (credit notes are `policy_documents` rows with `document_type = 'credit_note'`). Credit note printing gets its own print history, like tax invoices. One service builds tax-invoice rows and credit-note rows with the same keys and merges them; a thin controller exposes it. A Vue page under Premium Collection shows and exports it.

**Tech Stack:** Laravel (PHPUnit, sqlite in-memory feature tests as in `TaxInvoicePrintHistoryTest`), Vue 3, `node --test`, `AppTable`, `AppSelect`, `exportExcel` from `composables/useTableExport`, `nepali-date-converter`.

**Spec:** No separate spec file. The filters and column mapping below are the spec, from the user's screenshots of the target page.

## Filters (spec)

Layout as in the screenshots: red header bar "IRD VAT Sales Report", two filter columns, then a **View** button and an **Export To Excel** checkbox.

| Filter | Options | Applies to |
|---|---|---|
| Fiscal Year | `fiscal_years.fiscal_year` (e.g. `083-084`), default the default year | tax invoice `fiscal_year_id`; credit note's policy `fiscal_year_id` |
| Branch | `All` + enabled branches; fixed for branch-pinned users | `branch_id` |
| Vat Bill | `Both` (default), `Vat Bill Generated`, `Credit Note` | which row kinds are included |
| Policy Type | `Underwriting` (default), `Inward Facultative`, `Both` | inward = `policies.document_type` in `inward, 51, 52, 53, 54, 55, 56`; underwriting = everything else (including null) |
| Person Selection | `All` (default), `Customer`, `Entered By`; the search box beside it is disabled while `All` | `Customer`: name or PAN contains the text; `Entered By`: user name contains the text |
| Nepali Month | `Select` + Baisakh … Chaitra | sets Access Date From/To to that BS month inside the selected fiscal year (Shrawan–Chaitra in the first BS year, Baisakh–Ashadh in the second) |
| Access Date | From / To (AD), default today | bill date / credit note date, inclusive |

**View** loads the table. With **Export To Excel** ticked, View also downloads the same rows as Excel.

## Columns (spec)

One row per tax invoice and/or per credit note whose policy is not soft-deleted. Credit note amounts are **negative** so the totals row nets sales against returns.

| key | Header | Tax invoice row | Credit note row |
|---|---|---|---|
| `fiscal_year` | Fiscal Year | `fiscal_years.fiscal_year` via `tax_invoices.fiscal_year_id` | via `policies.fiscal_year_id` |
| `bill_type` | Bill_Type | `Tax Invoice` | `Credit Note` |
| `bill_no` | Bill_no | `tax_invoices.invoice_no` | `policy_documents.document_no` |
| `ref_bill_no` | Ref_Bill_No | null | latest `tax_invoices.invoice_no` with the same `policy_no` and `created_at <=` the credit note date; null if none |
| `customer_name` | Customer_name | `clients.c_name` | same |
| `customer_pan` | Customer_Pan | `client_kyc_details.pan_vat_no` | same |
| `bill_date` | Bill_Date | `tax_invoices.created_at`, `Y-m-d` | `policies.credit_note_generated_at`, `Y-m-d` |
| `nep_bill_date` | Nep_Bill_Date | `App\Support\NepaliDate::format(bill_date)` (`dd/mm/yyyy` BS) | same |
| `amount` | Amount | `premium_total.amount` | `-abs(premium_total.amount)` |
| `discount` | Discount | `0` | `0` |
| `taxable_amount` | Taxable_Amount | `amount - discount` | same |
| `tax_amount` | Tax_Amount | `vat.amount` | `-abs(vat.amount)` |
| `total_amount` | Total_Amount | `tax_invoices.total_amount` | `-abs(total.amount)` |
| `sync_with_ird` | Sync with IRD | `tax_invoices.is_synced_with_ird` | `policy_documents.is_synced_with_ird` |
| `is_bill_printed` | IS_Bill_Printed | any `tax_invoice_print_histories` row | any `credit_note_print_histories` row |
| `is_bill_active` | Is_bill_Active | `false` when a credit note's Ref_Bill_No is this bill | `true` |
| `printed_time` | Printed_Time | earliest `printed_at`, `Y-m-d H:i:s` | earliest credit note `printed_at` |
| `entered_by` | Entered_By | `users.name` via `tax_invoices.created_by`, else `policies.created_by` | via `policy_documents.created_by` |
| `printed_by` | Printed_by | `users.name` of the earliest print | same, from credit note prints |
| `is_realtime` | Is_realtime | `tax_invoices.is_realtime` | `policy_documents.is_realtime` |
| `payment_method` | Payment_Method | distinct `premium_collection_payments.method` joined with `, `; else `premium_collections.payment_mode`; else null | null |
| `vat_refund_amount` | VAT_Refund_Amount | `0` | `0` |
| `transaction_id` | Transaction_Id | `tax_invoices.ird_transaction_id` | `policy_documents.ird_transaction_id` |
| `reason_for_return` | Reason_for_Return | null | `Policy cancellation` when `policy_type = 'cancellation_policy'`, else `Premium refund` |
| `branch` | BRANCH | `branches.branch_name_english` | via `policies.branch_id` |

Amounts come from `policies.policy_summary`. For inward policies whose summary has no `total.amount`, use `PremiumComponentExtractor::summaryForPolicy()` (premium from `policy_data.our_share_premium`, VAT 13%).

Rows are ordered by `bill_date`, then tax invoices before credit notes, then `bill_no`.

**Defaults chosen for open questions (change before the task that uses them):**
- Discount and VAT_Refund_Amount: `0`; nothing in the system records them.
- Person Selection options `Customer` / `Entered By`: the screenshot shows only `All`; change in Task 3 if the real options differ.
- Credit note amounts negative in the combined table (Task 4).
- Ref_Bill_No: a policy number can have several bills (fresh, endorsements); the credit note points at the latest one issued before it.
- Reason_for_Return from the policy type, since refunds and cancellations have no reason field.
- Credit notes printed before Task 1 ships have no history and show IS_Bill_Printed `No`.

## Global Constraints
- Never commit; stop for review after each task and confirm before starting the next.
- Don't mention PeoplePro in code comments.
- Report problems in existing code in the TODO at the end of this plan; don't fix them mid-task.
- No IRD API integration in this plan: sync columns are added and shown, never set to true.
- Booleans show as `Yes`/`No` on screen and in Excel; amounts round to 2 places.

## Review Focus
1. Policy number with a fresh invoice and a later endorsement invoice, then a credit note: Ref_Bill_No is the endorsement invoice and only that bill is inactive (Task 4 test).
2. Invoice printed three times by two users: Printed_Time and Printed_by come from the **first** print and the row appears once; same for credit notes (Task 3 and Task 4 tests).
3. Inward policy with no saved summary: amounts come from `our_share_premium` at 13% VAT, not `0` (Task 3 test).
4. Nepali Month `Baisakh` with fiscal year `083-084` gives Baisakh **2084**, not 2083 (Task 5 test).
5. Branch-pinned user asking for another branch gets only their own branch, for both row kinds (Task 3 and Task 4 tests).

---

### Task 1: Credit note print history

**Files:**
- Create: `survey-api/database/migrations/2026_12_23_000001_create_credit_note_print_histories_table.php`
- Create: `survey-api/app/Models/CreditNotePrintHistory.php`
- Modify: `survey-api/app/Models/Policy.php:122` (add `creditNotePrintHistories()` beside `taxInvoicePrintHistories()`)
- Modify: `survey-api/app/Http/Controllers/Api/PolicyController.php` (add `printCreditNote` after `printTaxInvoice`), `survey-api/routes/api.php` (beside `credit-notes/{id}/generate`)
- Modify: `survey-frontend/src/components/underwriting/CreditNoteModal.vue:95-102` (`printNote`)
- Test: `survey-api/tests/Feature/CreditNotePrintHistoryTest.php`

**Interfaces (produces):**
- Table `credit_note_print_histories`: `id`, `policy_id` FK `policies` cascade, `printed_by` nullable FK `users` null on delete, `printed_at` timestamp; index `(policy_id, printed_at)`. Same shape as `tax_invoice_print_histories`.
- `POST /api/credit-notes/{id}/print` → `PolicyController::printCreditNote(Request $request, int $id)`: inside a transaction, locks the policy, aborts 404 unless `credit_note_generated_at` is set, records a row with the current user, returns `{ first_print: bool, copy_number: ?int, printed_at }` exactly like `printTaxInvoice`.
- `CreditNoteModal.printNote` awaits that call before `window.print()`; on a reprint it shows `Copy of origin N` on the note, the label tax invoices use; on an API error it shows the error toast and does not print.

- [x] **Step 1: Failing tests** mirroring `TaxInvoicePrintHistoryTest`: `test_first_print_and_reprints_receive_sequential_copy_details` (first `true`/null, then copy 1, 2; three rows; `printed_by` is the user) and `test_credit_note_not_generated_cannot_be_printed` (404).
- [x] **Step 2:** `cd survey-api && php artisan test --filter=CreditNotePrintHistoryTest`. Expected: FAIL.
- [x] **Step 3: Implement** the migration, model, relation, controller method, route and the modal change.
- [x] **Step 4:** Same command passes; `cd survey-frontend && npx vite build` succeeds.
- [ ] **Step 5: Browser check:** print a saved credit note twice; the second print says `Copy of origin 1`; two rows in `credit_note_print_histories`.
- [ ] **Step 6:** Stop for review.

### Task 2: IRD columns

**Files:**
- Create: `survey-api/database/migrations/2026_12_23_000002_add_ird_fields_to_tax_invoices_and_policy_documents.php`
- Modify: `survey-api/app/Http/Controllers/Api/PremiumCollectionController.php:32-36` (`ensureTaxInvoice` insert)
- Test: `survey-api/tests/Feature/IrdSalesReportTest.php`

**Interfaces (produces):**
- `tax_invoices`: `is_synced_with_ird` boolean default false, `is_realtime` boolean default false, `ird_synced_at` nullable timestamp, `ird_transaction_id` nullable string, `created_by` nullable FK `users` (`nullOnDelete`).
- `policy_documents`: `is_synced_with_ird`, `is_realtime`, `ird_synced_at`, `ird_transaction_id` (same types; `created_by` already exists).
- `ensureTaxInvoice` writes `created_by => auth()->id()`.

- [x] **Step 1: Failing test** `test_migration_adds_ird_columns_with_false_defaults`: build minimal sqlite `tax_invoices` and `policy_documents` tables, run the migration's `up()`, insert a row into each without the new columns; assert the flags are `0` and `ird_transaction_id` is null. `down()` removes the added columns.
- [x] **Step 2:** `cd survey-api && php artisan test --filter=IrdSalesReportTest`. Expected: FAIL (migration file missing).
- [x] **Step 3: Implement** the migration and the `created_by` line in `ensureTaxInvoice`.
- [x] **Step 4:** Same command. Expected: PASS.
- [ ] **Step 5:** Stop for review.

### Task 3: Tax invoice rows, filters and endpoint

**Files:**
- Create: `survey-api/app/Services/Reports/IrdSalesRegister.php`
- Create: `survey-api/app/Http/Controllers/Api/IrdSalesReportController.php`
- Modify: `survey-api/app/Services/Accounting/PremiumComponentExtractor.php:58` (`summaryForPolicy` private → public)
- Modify: `survey-api/routes/api.php` (inside the `permission:view policy` group near line 639)
- Test: `survey-api/tests/Feature/IrdSalesReportTest.php`

**Interfaces:**
- Consumes: Task 2 columns.
- Produces:
  - `IrdSalesRegister::rows(array $filters): Illuminate\Support\Collection` — items with exactly the Columns keys in order. This task returns tax invoice rows only. Filters: `fiscal_year_id` (required int), `branch_id` (?int), `vat_bill` (`both|tax_invoice|credit_note`), `policy_type` (`underwriting|inward|both`), `person` (`all|customer|entered_by`), `person_search` (?string), `from` / `to` (?`Y-m-d`, inclusive).
  - `GET /api/ird-sales-report` → `IrdSalesReportController@index` returns `{ "rows": [...] }`. Validates the filters (defaults `vat_bill=both`, `policy_type=underwriting`, `person=all`; `branch_id` exists and not disabled; `to` after_or_equal `from`); a branch-pinned user's `pinnedBranchId()` overrides `branch_id`.

Print history (first print per policy) and payment methods are each fetched once for the result and merged in PHP. Decode `policy_summary` in PHP; no `JSON_EXTRACT` (tests run on sqlite).

- [x] **Step 1: Failing tests** (sqlite schema with only the columns used):
  - `test_invoice_row_has_every_column`: summary `premium_total 1000`, `vat 130`, total `1130`, PAN `123456789`; keys equal the Columns list in order; `bill_type 'Tax Invoice'`, `ref_bill_no null`, `amount 1000.0`, `discount 0.0`, `taxable_amount 1000.0`, `tax_amount 130.0`, `total_amount 1130.0`, `sync_with_ird false`, `nep_bill_date === NepaliDate::format(bill_date)`.
  - `test_first_print_sets_printed_fields` (Review Focus 2): prints 10:00 by A, 11:00 by B, 12:00 by A → one row, printed `true`, time 10:00, by A. Unprinted → `false`, nulls.
  - `test_payment_methods_are_distinct`: two `Cash` + one `Cheque` → `"Cash, Cheque"`; uncollected → null.
  - `test_policy_type_filter`: an underwriting policy (null `document_type`) and an inward one (`document_type '51'`) → `underwriting` gives the first, `inward` the second, `both` both.
  - `test_inward_without_summary_uses_our_share_premium` (Review Focus 3): `our_share_premium 1000`, no summary → `amount 1000.0`, `tax_amount 130.0`.
  - `test_person_filter`: `customer` + `"ram"` matches the customer name, `customer` + the PAN matches, `entered_by` + the creator's name matches; `all` ignores `person_search`.
  - `test_filters_by_fiscal_year_branch_and_inclusive_dates`: bills on the first and last day of the range are included.
  - `test_pinned_branch_overrides_requested_branch` (Review Focus 5), via the controller.
  - `test_soft_deleted_policy_is_excluded`.
- [x] **Step 2:** `php artisan test --filter=IrdSalesReportTest`. Expected: FAIL.
- [x] **Step 3: Implement** the service, the visibility change, the controller and the route.
- [x] **Step 4:** Same command passes; `php artisan test --filter=TaxInvoicePrintHistoryTest` still passes.
- [ ] **Step 5:** Stop for review.

### Task 4: Credit note rows

**Files:**
- Modify: `survey-api/app/Services/Reports/IrdSalesRegister.php`
- Test: `survey-api/tests/Feature/IrdSalesReportTest.php`

**Interfaces:**
- Consumes: Task 3's `rows()` and filters, Task 1's `credit_note_print_histories`.
- Produces: `rows()` now also returns credit note rows per the Columns table, honouring `vat_bill`, `policy_type`, `person`, branch, fiscal year and dates (on `credit_note_generated_at`); tax invoice rows get `is_bill_active false` when a credit note references them.

- [x] **Step 1: Failing tests:**
  - `test_credit_note_row_has_every_column`: cancellation policy with summary `premium_total -1000`, `vat -130`, `total -1130` → `bill_type 'Credit Note'`, `amount -1000.0`, `tax_amount -130.0`, `total_amount -1130.0`, `reason_for_return 'Policy cancellation'`, `payment_method null`; a refund type gives `'Premium refund'`. A summary with positive amounts gives the same negative values.
  - `test_ref_bill_is_latest_invoice_before_credit_note` (Review Focus 1): fresh invoice day 1, endorsement invoice day 5, credit note day 7, invoice day 9 → `ref_bill_no` is the day-5 invoice; only that invoice row has `is_bill_active false`.
  - `test_credit_note_print_fields` (Review Focus 2): first of two prints sets `printed_time` / `printed_by`; unprinted → `false`, nulls.
  - `test_vat_bill_filter`: `tax_invoice` gives only invoices, `credit_note` only credit notes, `both` both, ordered by date with the invoice first on the same day.
  - `test_credit_notes_respect_pinned_branch_and_dates` (Review Focus 5).
  - `test_policy_without_credit_note_generated_at_is_excluded`.
- [x] **Step 2:** `php artisan test --filter=IrdSalesReportTest`. Expected: FAIL.
- [x] **Step 3: Implement** the credit note query and merge.
- [x] **Step 4:** Same command. Expected: PASS.
- [ ] **Step 5:** Stop for review.

### Task 5: Report page and menu

**Files:**
- Create: `survey-frontend/src/lib/irdSalesReport.js`, `survey-frontend/src/lib/irdSalesReport.test.js`
- Create: `survey-frontend/src/views/underwriting/IrdSalesReport.vue`
- Modify: `survey-frontend/src/router/index.js` (after the credit-note route near line 124), `components/layout/Sidebar.vue:281`, `layouts/Workspace.vue`, `lib/pageTabs.js`, `layouts/AppLayout.vue`, `layouts/AppShell.vue` (wherever `premium-collection/credit-note` is registered, add the new path the same way)

**Interfaces:**
- Consumes: `GET /api/ird-sales-report` with Task 3's filter names.
- Produces:
  - `IRD_COLUMNS: Array<{ key, label }>` — the 25 Columns entries in order.
  - `displayValue(key, value): string` — booleans → `Yes`/`No`, amount keys → 2 decimals (negatives keep the minus), null → `''`.
  - `exportRows(rows): Array<object>` keyed by label for `exportExcel`.
  - `bsMonthRange(fiscalYear: string, month: string): { from: 'YYYY-MM-DD', to: 'YYYY-MM-DD' } | null` — `fiscalYear` like `'083-084'` (two-digit years mean 20xx BS); Shrawan–Chaitra use the first year, Baisakh–Ashadh the second; returns AD dates via `nepali-date-converter`; null for an unknown month.

- [x] **Step 1: Failing tests:** `IRD_COLUMNS` labels equal the 25 headers in order; `displayValue('sync_with_ird', false) === 'No'`; `displayValue('tax_amount', -130) === '-130.00'`; `displayValue('customer_pan', null) === ''`; `exportRows([row])` keys equal the labels; `bsMonthRange('083-084', 'Shrawan').from` is the AD date of 2083-04-01 BS; `bsMonthRange('083-084', 'Baisakh').from` is the AD date of 2084-01-01 BS (Review Focus 4); `.to` is the last day of that BS month; `bsMonthRange('083-084', 'Foo') === null`.
- [x] **Step 2:** `cd survey-frontend && node --test src/lib/irdSalesReport.test.js`. Expected: FAIL.
- [x] **Step 3: Implement** the lib, then the page laid out as in the Filters spec: red header bar, the seven filters in two columns, View button, Export To Excel checkbox. Choosing a Nepali Month fills From/To; editing a date clears the month. The Person search box is disabled while Person Selection is `All`. Branch is hidden for pinned users. `AppTable` with horizontal scroll and a totals row for the amount columns. With Export To Excel ticked, View also calls `exportExcel` with file name `ird-vat-sales-<from>-to-<to>`. Route `/underwriting/premium-collection/ird-sales-report`, permission `view policy`; sidebar label `IRD VAT Sales Report` after Credit Note.
- [x] **Step 4:** `node --test src/lib/irdSalesReport.test.js` passes; `npx vite build` succeeds.
- [ ] **Step 5: Browser check:** generate, print and collect a tax invoice, then generate and print a credit note on that policy. `Both` shows both rows with Ref_Bill_No set, the bill inactive, both printed, and the totals netted; `Vat Bill Generated` and `Credit Note` each show one. An inward VAT bill appears only under `Inward Facultative` / `Both`. Nepali Month fills the dates. Export To Excel downloads the shown rows with the 25 headers. Tax Invoice and Credit Note pages still load.
- [ ] **Step 6:** Stop for review.

---

## TODO (existing issues found, not fixed here)
- `PolicyController::taxInvoices` (line ~3393) runs 4–5 queries per row (tax invoice, collection, deposit, payments, adjustments).
- `PolicyController::taxInvoices` filters `from`/`to` on `p.created_at`, not on the invoice date.
- `tax_invoices` had no `created_by`; invoices generated before Task 2 fall back to the policy creator.
- Refunds and cancellations have no reason field.
- `PremiumComponentExtractor::summaryForPolicy` reads `default_stamp_duty` from `site_settings` on every call.
- `PolicyApprovalEndorsementTest`: 3 of 4 tests fail with `no such column: agent_id`; the test's sqlite `policies` table predates the `agent_id` column.
