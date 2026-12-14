# Sales Book (बिक्री खाता) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A printable, Excel-exportable "बिक्री खाता" page in the statutory VAT Rule 23(1)(ज) layout, listing every tax invoice and credit note in a BS month or date range with the buyer's name and PAN from KYC, split into exempt and taxable sales.

**Architecture:** No new data. A small service `SalesBook` takes the rows that the existing `IrdSalesRegister::rows()` already builds (tax invoices joined to policy, client, KYC; credit notes as negative rows) and maps each one to the sales book columns. A thin controller returns those rows plus the company PAN and name from `site_settings`. A Vue page under Premium Collection renders the two-row statutory header, prints in landscape, and exports to Excel.

**Tech Stack:** Laravel (PHPUnit, sqlite in-memory feature tests as in `tests/Feature/IrdSalesReportTest.php`), Vue 3, `node --test`, `exportExcel` from `composables/useTableExport`, `bsMonthRange` / `NEPALI_MONTHS` from `lib/irdSalesReport.js`, `nepali-date-converter`.

**Spec:** No separate spec file. The user's screenshot of the IRD sales book form is the spec, transcribed below.

## Form (spec)

Title block, centred:
```
बिक्री खाता
(नियम २३ को उपनियम (१) को खण्ड (ज) संग सम्बन्धित )
करदाता दर्ता नं (PAN) : <company_pan_no>   करदाताको नाम: <company_name_nepali>   साल: <BS year>   महिना: <BS month>   कर अवधि: <BS from> देखि <BS to> सम्म
```

Columns (two header rows; `कर योग्य बिक्री` spans 8–9, `निकासी` spans 10–13):

| # | key | Header | Value |
|---|---|---|---|
| 1 | `sn` | क्र.सं. | 1-based row number after sorting |
| 2 | `date` | मिति | register `nep_bill_date` (BS) |
| 3 | `invoice_no` | बीजक नम्बर | register `bill_no` |
| 4 | `buyer_name` | खरिदकर्ताको नाम | register `customer_name` (`clients.c_name`) |
| 5 | `buyer_pan` | खरिदकर्ताको स्थायी लेखा नम्बर | register `customer_pan` (`client_kyc_details.pan_vat_no`) |
| 6 | `total_sales` | जम्मा बिक्री / निकासी (रु) | `exempt_sales + taxable_value + tax + export_value` |
| 7 | `exempt_sales` | स्थानीय कर छुटको बिक्री मूल्य (रु) | register `amount` when register `tax_amount == 0`, else `0` |
| 8 | `taxable_value` | कर योग्य बिक्री → मूल्य (रु) | register `taxable_amount` when register `tax_amount != 0`, else `0` |
| 9 | `tax` | कर योग्य बिक्री → कर (रु) | register `tax_amount` |
| 10 | `export_value` | निकासी → निकासी गरेको वस्तु वा सेवाको मूल्य (रु) | `0` |
| 11 | `export_country` | निकासी गरेको देश | null |
| 12 | `export_declaration_no` | निकासी प्रज्ञापनपत्र नम्बर | null |
| 13 | `export_declaration_date` | निकासी प्रज्ञापनपत्र मिति | null |

Bottom row: `जम्मा` with the sums of columns 6–10.

## How it connects

- **Policy:** through `IrdSalesRegister`, which joins `tax_invoices` / credit-note `policy_documents` to `policies` (branch, fiscal year, `policy_summary` amounts, soft-delete exclusion, inward handling).
- **KYC:** buyer PAN is `client_kyc_details.pan_vat_no` and buyer name is `clients.c_name`, both already selected by the register.
- **Credit notes:** included as their own rows with negative amounts (the register already negates them), so the monthly totals are net of returns.
- **Tax payment / collection:** *not* connected. The sales book records a sale on the invoice date whether or not the premium has been collected, so `premium_collections` has no place here. The Tax Invoices page (`TaxCollection.vue`) stays as is.

**Defaults chosen for open questions (change before the task that uses them):**
- **Exempt vs taxable:** a bill is exempt when its VAT is `0` (the class-wise VAT setting is 0% for that class); nothing else marks exemption.
- **Column 6 excludes stamp duty.** Stamp duty is a government levy, not a sale, so `total_sales` is `7 + 8 + 9 + 10` and will be lower than the register's `total_amount`. Confirm with accounts.
- **Exports:** an insurer has none; columns 10–13 are always 0 or blank.
- **Policy types:** underwriting and inward are both sales, so the page always asks the register for `policy_type = both` and `vat_bill = both`.
- **Company name:** `company_name_nepali`, falling back to `company_name`; PAN is `company_pan_no`, falling back to `company_vat_no`.
- **Excel:** a flat header with the group prefixed (`कर योग्य बिक्री - मूल्य (रु)`); the two-row header lives only on screen and in print.

## Global Constraints
- Never commit; stop for review after each task and confirm before starting the next.
- Don't mention PeoplePro in code comments.
- Report problems in existing code in the TODO at the end of this plan; don't fix them mid-task.
- Don't change `IrdSalesRegister` behaviour or columns; the IRD VAT Sales Report must stay identical.
- Amounts round to 2 places; on screen they show with 2 decimals, negatives with a leading minus.
- Route permission is `view policy`, the same as `ird-sales-report`.

## Review Focus
1. Month with a credit note against an invoice from the same month: both rows appear, the credit note negative, and column totals net to 0 for that pair (Task 1 test).
2. A 0%-VAT (exempt) bill and a 13% bill in the same month: the first fills only column 7, the second only 8–9; totals column 6 = 7 + 8 + 9 (Task 1 test).
3. Customer without a KYC row or PAN: the row still appears with an empty PAN, not dropped (Task 1 test).
4. Branch-pinned user requesting another branch gets only their own branch (Task 1 test).
5. Baisakh in fiscal year `083-084` shows `साल: 2084` and कर अवधि inside 2084, not 2083 (Task 2 test).

---

### Task 1: Sales book rows and endpoint

**Files:**
- Create: `survey-api/app/Services/Reports/SalesBook.php`
- Create: `survey-api/app/Http/Controllers/Api/SalesBookController.php`
- Modify: `survey-api/routes/api.php:643` (add the route after `ird-sales-report`)
- Test: `survey-api/tests/Feature/IrdSalesReportTest.php` (reuses its sqlite schema and helpers; add `site_settings` rows where needed)

**Interfaces:**
- Consumes: `IrdSalesRegister::rows(array $filters): Collection` (keys in `IrdSalesRegister::COLUMNS`).
- Produces:
  - `SalesBook::COLUMNS` — the 13 keys of the Form table, in order.
  - `SalesBook::fromRegisterRow(array $row): array` (static, pure) — the Form table mapping without `sn`.
  - `SalesBook::rows(array $filters): Collection` — calls the register with `vat_bill = both`, `policy_type = both` and the caller's `fiscal_year_id`, `branch_id`, `from`, `to`; maps each row; adds `sn` from 1.
  - `SalesBook::totals(Collection $rows): array` — `total_sales`, `exempt_sales`, `taxable_value`, `tax`, `export_value`, each rounded to 2.
  - `GET /api/sales-book` → `SalesBookController@index` returns `{ company: { name, pan }, rows: [...], totals: {...} }`. Validates `fiscal_year_id` (required, exists), `branch_id` (nullable, enabled branch), `from`, `to` (nullable dates, `to` after_or_equal `from`). A pinned user's `pinnedBranchId()` overrides `branch_id`, as in `IrdSalesReportController`.

- [x] **Step 1: Failing tests**
  - `test_sales_book_maps_taxable_invoice`: `fromRegisterRow` on an invoice row with `amount 1000`, `taxable_amount 1000`, `tax_amount 130`, `total_amount 1180` (stamp 50) → `exempt_sales 0.0`, `taxable_value 1000.0`, `tax 130.0`, `total_sales 1130.0`, `export_value 0.0`, `export_country null`; `invoice_no`, `buyer_name`, `buyer_pan`, `date` copied from `bill_no`, `customer_name`, `customer_pan`, `nep_bill_date`.
  - `test_sales_book_maps_exempt_invoice` (Review Focus 2): `amount 500`, `tax_amount 0` → `exempt_sales 500.0`, `taxable_value 0.0`, `tax 0.0`, `total_sales 500.0`.
  - `test_sales_book_credit_note_nets_invoice` (Review Focus 1): seed an invoice (premium 1000, VAT 130) and its credit note in the same range → `rows()` returns 2 rows with `sn` 1 and 2, the credit note `taxable_value -1000.0`, `tax -130.0`; `totals()` gives `total_sales 0.0`, `tax 0.0`.
  - `test_sales_book_includes_inward_and_customers_without_kyc` (Review Focus 3): an inward invoice whose client has no `client_kyc_details` row appears with `buyer_pan null`.
  - `test_sales_book_endpoint_returns_company_and_pins_branch` (Review Focus 4): `site_settings` with `company_name_nepali 'क इन्स्योरेन्स लिमिटेड'` and `company_pan_no '600000000'`; a pinned user asking for another branch → only their branch's rows, `company.pan === '600000000'`; with `company_name_nepali` missing, `company.name` falls back to `company_name`.
- [x] **Step 2:** `cd survey-api && php artisan test --filter=IrdSalesReportTest`. Expected: the new tests FAIL (class `SalesBook` not found); existing tests still pass.
- [x] **Step 3: Implement** the service, controller and route. Read company settings with `SiteSetting::getValue()`.
- [x] **Step 4:** Same command. Expected: all PASS.
- [ ] **Step 5:** Stop for review.

### Task 2: Sales book page, print and menu

**Files:**
- Create: `survey-frontend/src/lib/salesBook.js`, `survey-frontend/src/lib/salesBook.test.js`
- Create: `survey-frontend/src/views/underwriting/SalesBook.vue`
- Modify: `survey-frontend/src/router/index.js:129`, `src/components/layout/Sidebar.vue:282`, `src/layouts/AppLayout.vue:461`, `src/layouts/AppShell.vue:691`, `src/layouts/Workspace.vue:92,132` (register `/underwriting/premium-collection/sales-book` exactly the way `ird-sales-report` is, right after it)

**Interfaces:**
- Consumes: `GET /api/sales-book` from Task 1; `bsMonthRange`, `NEPALI_MONTHS` from `@/lib/irdSalesReport`.
- Produces:
  - `SALES_BOOK_COLUMNS: Array<{ key, label, group?: 'taxable' | 'export', exportLabel }>` — the 13 Form columns in order; `exportLabel` is `"<group header> - <label>"` for grouped columns, else `label`.
  - `SALES_BOOK_GROUPS = [{ label: 'कर योग्य बिक्री', span: 2 }, { label: 'निकासी', span: 4 }]`.
  - `formatAmount(value): string` — 2 decimals, `en-IN` grouping, negatives with `-`; null → `''`.
  - `bsDate(isoDate: string): string` — `YYYY/MM/DD` BS; `''` for empty.
  - `periodHeader(fiscalYear: string, month: string, from: string, to: string): { year: string, month: string, from: string, to: string }` — `year` is the BS year of `from` (so Baisakh of `083-084` gives `2084`), `month` the Nepali month name or `''`, `from`/`to` via `bsDate`.

- [x] **Step 1: Failing tests** in `salesBook.test.js`: `SALES_BOOK_COLUMNS.map(c => c.label)` equals the 13 headers in the Form table; the `tax` column's `exportLabel === 'कर योग्य बिक्री - कर (रु)'`; `formatAmount(-1130) === '-1,130.00'`; `formatAmount(null) === ''`; `bsDate('')=== ''`; `periodHeader('083-084', 'Baisakh', <bsMonthRange Baisakh from>, <to>).year === '2084'` (Review Focus 5); `periodHeader('083-084', 'Shrawan', …).year === '2083'`.
- [x] **Step 2:** `cd survey-frontend && node --test src/lib/salesBook.test.js`. Expected: FAIL (module not found).
- [x] **Step 3: Implement** the lib, then the page:
  - Filters bar (hidden in print): Fiscal Year, Branch (hidden for pinned users, same check as `IrdSalesReport.vue`), Nepali Month, From/To (Nepali Month fills From/To; editing a date clears it, as in `IrdSalesReport.vue`), **View**, **Print**, **Export To Excel** buttons.
  - Report: the Form title block with `company.name`, `company.pan` and `periodHeader(...)`; a plain `<table>` (not `AppTable`, which has no grouped header) with the two header rows from `SALES_BOOK_COLUMNS` / `SALES_BOOK_GROUPS`, a body row per row, and the `जम्मा` totals row. Amount cells right-aligned via `formatAmount`.
  - Print: `window.print()`; `@media print` hides app chrome and filters, `@page { size: A4 landscape; margin: 8mm }`, table borders black, header rows repeat on each page (`thead { display: table-header-group }`).
  - Excel: `exportExcel(SALES_BOOK_COLUMNS.map(c => ({ ...c, label: c.exportLabel })), [...rows, totalsRow], 'sales-book-<from>-to-<to>', isAmount, { title: 'बिक्री खाता - <company name> - PAN <pan> - <BS from> देखि <BS to> सम्म' })`.
  - Route `/underwriting/premium-collection/sales-book`, permission `view policy`, sidebar label `Sales Book (बिक्री खाता)` after `IRD VAT Sales Report`.
- [x] **Step 4:** `node --test src/lib/salesBook.test.js` passes; `node --test src/lib/irdSalesReport.test.js` still passes; `npx vite build` succeeds.
- [x] **Step 5: Browser check (screen only; print and Excel left to the user):** pick a month with a 13% invoice, a 0%-VAT invoice and a credit note: the header shows the company PAN and Nepali name and the right BS year/month/period; the exempt bill fills only column 7; the credit note is negative; the `जम्मा` row adds up. Print preview is one landscape table with repeated headers. Excel downloads the same rows with the title line and a totals row. IRD VAT Sales Report still loads unchanged.
- [ ] **Step 6:** Stop for review.

---

## Final review (fresh reviewer, Opus)
- Fixed (Critical): the page's unscoped `@media print` / `@page` rules stayed loaded and blanked tax invoice / credit note prints. Print rules now live in `SALES_BOOK_PRINT_CSS`, added by `printSheet()` only for its own print and removed on `afterprint` — `print CSS exists only while the sales book prints` RED→GREEN; frontend lib 14/14, backend 27/27, build OK.
- Fixed (Important): heading/Excel BS dates didn't match the rows. Superseded by the user's request: row मिति, the कर अवधि heading and the Excel मिति all follow Company Settings `nepali_date_format` (`bsDisplayFormat()`, default `YYYY/MM/DD`) via `rowBsDate` / `bsDate` / `periodHeader(..., format)` — tests RED→GREEN, lib 15/15.
- Added (Important, test gap): `test_sales_book_splits_exempt_and_taxable_bills_in_one_month` (exempt + 13% bill + exempt credit note via `rows()`); passed on first run since the behaviour was already correct.
- Deferred minors: महिना shows the English month name; साल shows only the start year for ranges crossing the BS new year, and कर अवधि is `…` with no dates; new tests sit between `invoice()` and its docblock; no 422 validation test for `/api/sales-book`; Excel shows whole-number amounts without `.00` (shared `exportExcel` number format); table headers lack `scope` / `<caption>`.

## TODO (existing issues found, not fixed here)
- `SiteSetting::getValue()` runs one query per key; the controller reads up to four keys per request.
- Refund and cancellation policies get a **tax invoice with negative amounts** as well as their credit note (local data: policy `21/ENG/CAR/01/000001/2083-084` has TI/000010 on refund policy 643 and TI/000011 on cancellation policy 644, plus CN/000002 and CN/000001 for the same policies). The IRD VAT Sales Report and the sales book therefore count each reversal twice: one 1,09,640.23 sale is reversed four times. Either stop issuing tax invoices for refund/cancellation policies or skip them in `IrdSalesRegister::invoiceRows`.
- The same policy has both a refund and a full cancellation with the full premium; nothing stops reversing one sale twice.
- `PremiumReceiptModal.vue`'s unscoped print CSS (`body > *:not(.tax-invoice-print-target) { display: none }`, `body * { visibility: hidden }`) stays loaded after the modal is used and blanks other pages' prints; the sales book overrides it with higher-specificity rules.
