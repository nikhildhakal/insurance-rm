# Agency Commission Payment Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** An Accounting page where one agent's commission for many policies is recorded as paid under one auto-numbered commission voucher, plus a statement of what was paid.

**Architecture:** Amounts are read from the premium voucher (PR) already posted for each policy, so the page always agrees with the ledger. Two new tables record payments. Saving posts **no** accounting voucher. A `CommissionRegister` service owns both queries and the save; one controller exposes it; one Vue page uses it.

**Tech Stack:** Laravel 12 / PHP 8.4, PHPUnit on in-memory SQLite (`tests/Support/AccountingTestDatabase.php`). Vue 3 `<script setup>`, `node --test` for `src/lib/*.test.js`.

**Spec:** The user's request of 2026-12-03 (spreadsheet sketch and old-system screenshots), summarised here.
- Filters: Fiscal Year, Branch, Month, Date From, Date To (AD), Date To Take, Field Officer, Agent, Voucher Number, Order by, Summarize Report. Buttons: Pay Commission, View.
- Order by: Vat Bill Number, Vat Bill Date, Receipt Number, Receipt Date, Document Number, Insured Name.
- View columns: S.No, Policy/Endt No, Payment Type, Voucher No, VAT Bill No., Vat Bill Date, Receipt No, Receipt Date, Insured Name, Bank/Finance, Premium, Commission Amount, TDS, Net Paid.
- Pay columns: tick box, Commission Id, Issued Date, Insured/Party, Agent Code, Agent Name, Document No, Policy Bill, Vat Bill, Vat Date, Actual Premium, Premium, Commission, Tax, Paid Commission, Paid Tax, Payable Commission, Payable Tax, Balance Commission, Balance Tax. Voucher Number is auto generated. Buttons: Save, Preview.

**Owner decisions (2026-12-03):**
1. The PR voucher posted at tax invoice stays exactly as it is (Dr Commission Expense, Cr TDS, Cr Agent net). No change to old vouchers.
2. A policy is payable only once its premium is collected.
3. Full payment only; no partial amounts.
4. Save **records only**. The Payment Voucher is entered by hand.

Execution: never commit (user rule). Each task's last step is "stop for review". Confirm with the user before starting each next task. Paths are relative to `/mnt/work/office/survey`.

## Global Constraints

- Do not modify `PremiumVoucherBuilder`, `PremiumVoucherPoster`, `PremiumComponentExtractor` or any `transaction*` table.
- Commission voucher number: `DocumentNumberService::next('commission_voucher', 'CMV', $branchId, $fiscalYearId)`.
- Money is rounded to 2 decimals and compared in paisa, never as raw floats.
- Reading needs `view accounting`; saving needs `create accounting`.
- A user with `pinnedBranchId()` sees and pays only that branch.
- Menu and page title: `Agency Commission Payment`. Path: `/accounting/commission-payment`.
- Keep "PeoplePro" out of comments.
- Problems found in existing code go to the **TODO** section. Don't fix them mid-task.

**Field meanings (interpretations, to confirm at plan review):**

| Screen field | Source |
|---|---|
| Commission / Tax / net | PR voucher lines with `general_ledger` = the `agency_commission` / `tds_on_commission` labels in `AccountHeadMapping::COMPONENTS`; net = the line with `party_type = User::class` |
| Commission Id | policy id |
| Agent / Agent Code | party of the PR agent line: `users.name` / `user_profiles.code`, else `users.code` |
| Field Officer | `policy_data.development_officer` (users.id) |
| Policy Bill and Vat Bill | both `tax_invoices.invoice_no` (a refund shows its credit note number) |
| Vat Date | `tax_invoices.created_at` date (refund: `credit_note_generated_at`) |
| Receipt No / Date, Payment Type | `premium_collections.receipt_no`, `collection_date`, `payment_mode` |
| Actual Premium | `policy_summary.premium_total.amount` |
| Premium | `PremiumComponentExtractor::calculate($summary, [], null, $policy->isEndorsement())->commissionBase`; Actual Premium if that throws |
| Bank/Finance | `policy_data.bank_finance`, else the client named by `bank_finance_client_id` |
| Month | frontend only: picking a month of the fiscal year fills Date From / To |
| Date To Take | `vat_date` (default) or `receipt_date`: which date From / To filter |
| Payable Commission / Tax | net / TDS of the row. Paid = 0, Balance Commission = gross, Balance Tax = TDS |

**Refund claw-back (a decision made here, to confirm):** a refund or cancellation PR carries negative commission. It is listed for its agent with negative amounts, whatever the date filters say, and needs no premium receipt. A save must include all of the agent's outstanding negative rows, and the total net must be above zero.

## Review Focus

1. The same policy saved twice (double click, two users) → second save gets 422, one record exists. (Task 2)
2. Agent has an unpaid refund and the user ticks only positive rows → 422 naming the documents. (Task 2)
3. Rows of two agents ticked under "Agent: All" → 422, nothing saved. (Task 2)
4. Direct business (no agent line) or a deleted PR voucher → never listed. (Task 1)
5. A branch-pinned user posts another branch's policy id → 422. (Task 2)

---

### Task 1: Schema and payable list

**Files:**
- Create: `survey-api/database/migrations/2026_12_22_000001_create_commission_payment_tables.php`
- Create: `survey-api/app/Models/CommissionPayment.php`, `survey-api/app/Models/CommissionPaymentItem.php`
- Create: `survey-api/app/Services/Accounting/CommissionRegister.php`
- Create: `survey-api/app/Http/Controllers/Api/CommissionPaymentController.php`
- Modify: `survey-api/routes/api.php` (the `view accounting` group, near `/accounting/ledger-report`)
- Test: `survey-api/tests/Feature/CommissionPaymentTest.php`

**Interfaces:**
- Produces tables:
  - `commission_payments`: id, `voucher_no` string unique, `agent_id`, `branch_id` nullable, `fiscal_year_id` nullable, `payment_date` date, `total_commission`, `total_tds`, `total_net` decimal(15,2), `created_by`, timestamps.
  - `commission_payment_items`: id, `commission_payment_id` FK cascade, `policy_id` **unique**, `actual_premium`, `premium`, `commission`, `tds`, `net` decimal(15,2), timestamps.
  - External ids are plain indexed unsigned big integers.
- Produces `CommissionPayment::items(): HasMany`.
- Produces `CommissionRegister::payable(array $filters): array` (list of rows). Filters: `fiscal_year_id, branch_id, date_from, date_to, date_basis ('vat_date'|'receipt_date'), field_officer_id, agent_id, order_by ('vat_bill_no'|'vat_date'|'receipt_no'|'receipt_date'|'document_no'|'insured_name')`.
- Row keys: `policy_id, agent_id, agent_code, agent_name, branch_id, fiscal_year_id, issued_date, insured_name, bank_finance, policy_number, document_no, vat_bill_no, vat_date, receipt_no, receipt_date, payment_type, actual_premium, premium, commission, tds, net, is_refund`.
- `GET /api/accounting/commission-payments/payable` → `{data: row[]}`.
- `GET /api/accounting/commission-payments/options` → `{fiscal_years, branches, field_officers, agents, voucher_numbers, pinned_branch_id}`; lists are `{id, name}` except `voucher_numbers` (strings) and `fiscal_years` (`id, fiscal_year, start_date, end_date, is_default`). Agents are all users with the `agent` role (as Agency Management lists them), plus users that have a PR agent line (owner change, 2026-12-04).

- [x] **Step 1: Test harness and failing tests**

`use AccountingTestDatabase`. In `setUp` also create stub tables `policies` (copy the column list from `tests/Support/PolicyRollupSchema.php`), `tax_invoices`, `premium_collections`, `policy_documents`, `branches`, `numbering_settings`, `numbering_sequences` with the columns the real migrations define, then run the new migration. Add a helper `commissionPolicy(array $overrides = []): int` that inserts an approved policy, tax invoice, premium receipt and a PR entry with the three commission lines (defaults: commission 950.00, TDS 190.00, net 760.00, agent user "Agent One" code `213`).

```php
public function test_lists_collected_unpaid_commission_from_the_premium_voucher(): void
{
    $id = $this->commissionPolicy();
    $row = $this->getJson('/api/accounting/commission-payments/payable')->assertOk()->json('data.0');
    $this->assertSame([$id, '213', 950.0, 190.0, 760.0],
        [$row['policy_id'], $row['agent_code'], (float) $row['commission'], (float) $row['tds'], (float) $row['net']]);
}
```

Further tests, one assertion set each:
- `test_uncollected_premium_is_not_listed`: no receipt → `data` empty.
- `test_direct_business_and_deleted_vouchers_are_not_listed`: PR without agent line, and a soft-deleted PR → empty.
- `test_refund_is_listed_negative_regardless_of_dates`: refund PR (lines on opposite sides), no invoice or receipt, `date_from` after it → `net` = -760.0, `is_refund` true.
- `test_filters_by_agent_field_officer_and_date_basis`: two policies; each filter returns only the matching id. `date_basis=receipt_date` filters on the receipt date.
- `test_orders_by_insured_name`.
- `test_pinned_branch_user_sees_only_own_branch` (stub `pinnedBranchId` through whatever `User::pinnedBranchId()` reads).

- [x] **Step 2: Run** `cd survey-api && php artisan test tests/Feature/CommissionPaymentTest.php`. Expected: FAIL (migration missing).

- [x] **Step 3: Write the migration and models.**

- [x] **Step 4: Implement `payable()`, the controller's `payable` and `options`, and the routes.** Base query is `transaction_entries` of type `TransactionType::PREMIUM_VOUCHER` with `deleted_at` null, joined to its `User` party line; policy ids already in `commission_payment_items` are excluded. Sort and filter in PHP/SQL that runs on both MySQL and SQLite (no raw `JSON_UNQUOTE`).

- [x] **Step 5: Run** the test file. Expected: PASS.

- [x] **Step 6: Stop for review.** No commit.

Done 2026-12-03. Rulings: agent code is read from `user_profiles.code` (falls back to `users.code`), because that is where the profile saves it. Rows also carry `field_officer_id`, used by the filter. `CommissionRegister::agentLines()` is public so `options` can reuse it.

---

### Task 2: Save a commission voucher

**Files:**
- Modify: `CommissionRegister.php`, `CommissionPaymentController.php`, `routes/api.php` (`create accounting` group)
- Test: `tests/Feature/CommissionPaymentTest.php`

**Interfaces:**
- Consumes: `payable()` rows.
- Produces: `CommissionRegister::pay(array $policyIds, string $paymentDate, int $userId, ?int $pinnedBranchId): CommissionPayment`.
- `POST /api/accounting/commission-payments` body `{policy_ids: int[], payment_date: 'Y-m-d'}` → 201 `{id, voucher_no, total_commission, total_tds, total_net}`. Errors are 422 on key `policy_ids`.

- [x] **Step 1: Failing tests**

```php
public function test_one_voucher_pays_several_policies_and_posts_nothing(): void
{
    $ids = [$this->commissionPolicy(), $this->commissionPolicy()];
    $entries = TransactionEntry::count();
    $this->postJson('/api/accounting/commission-payments', ['policy_ids' => $ids, 'payment_date' => '2026-06-10'])
        ->assertCreated()->assertJsonPath('total_net', '1520.00');
    $this->assertDatabaseCount('commission_payment_items', 2);
    $this->assertSame($entries, TransactionEntry::count());
    $this->getJson('/api/accounting/commission-payments/payable')->assertJsonCount(0, 'data');
}
```

Further tests, each asserting 422 and `assertDatabaseCount('commission_payments', ...)` unchanged, with these messages:
- `test_a_policy_cannot_be_paid_twice`: `Some selected policies are no longer payable. Reload the list.`
- `test_one_voucher_is_for_one_agent`: `Select policies of one agent only.`
- `test_outstanding_refunds_must_be_included`: `Include the agent's outstanding refunds: {document_no, ...}.`
- `test_net_must_be_positive`: `The net payable must be above zero.`
- `test_pinned_branch_user_cannot_pay_another_branch`: same message as "no longer payable".

Plus `test_refund_is_netted` (950/190 policy plus a -95/-19 refund → `total_net` `684.00`) and `test_saving_needs_create_accounting` (403).

- [x] **Step 2: Run** the test file. Expected: new tests FAIL (404/405).

- [x] **Step 3: Implement `pay()`** inside `DB::transaction`: lock the selected `policies` rows (`lockForUpdate`) first, then recompute from `payable()` so amounts never come from the request. Voucher `branch_id` is the rows' common branch, else null; `fiscal_year_id` is `FiscalYear::idForDate($paymentDate)`. The unique `policy_id` index is the backstop.

- [x] **Step 4: Run** the test file. Expected: PASS.

- [x] **Step 5: Stop for review.**

Done 2026-12-03. Ruling: a branch-pinned user only has to include the outstanding refunds of their own branch, since they cannot pay another branch. Cost if wrong: that user can pay an agent without deducting a refund booked in another branch.

---

### Task 3: Statement (View)

**Files:**
- Modify: `CommissionRegister.php`, `CommissionPaymentController.php`, `routes/api.php` (`view accounting` group)
- Test: `tests/Feature/CommissionPaymentTest.php`

**Interfaces:**
- Produces: `CommissionRegister::paid(array $filters): array`. Same filters as `payable()` plus `voucher_no`.
- Row keys: the `payable()` keys plus `voucher_no, payment_date`. Amounts come from the saved items, not the ledger.
- `GET /api/accounting/commission-payments?...&summary=0|1` → `{data: row[], totals: {premium, commission, tds, net}}`.
- With `summary=1`, one row per voucher: `voucher_no, payment_date, agent_code, agent_name, policy_count, premium, commission, tds, net`.

- [x] **Step 1: Failing tests** `test_statement_lists_paid_policies_with_totals` (two paid policies → two rows with the same `voucher_no`, `totals.net` 1520.0), `test_statement_filters_by_voucher_number`, `test_summary_is_one_row_per_voucher` (`policy_count` 2, `commission` 1900.0), `test_statement_keeps_amounts_if_the_ledger_changes` (soft-delete the PR after paying → row still shows 760.0).
- [x] **Step 2: Run** the test file. Expected: FAIL.
- [x] **Step 3: Implement `paid()` and `index`**, sharing the row-building code with `payable()`.
- [x] **Step 4: Run** the test file. Expected: PASS.
- [x] **Step 5: Stop for review.**

Done 2026-12-03. Rulings: date and fiscal year filters apply to refunds on the statement (only the payable list keeps them regardless). Summary totals cover the filtered rows. A policy deleted after payment stays on the statement.

---

### Task 4: Frontend helpers

**Files:**
- Create: `survey-frontend/src/lib/commissionPayment.js`, `survey-frontend/src/lib/commissionPayment.test.js`

**Interfaces:**
- `monthOptions(fiscalYear: {start_date, end_date}): {value: 'YYYY-MM', label: 'Jul 2026', from, to}[]`, clipped to the fiscal year.
- `payRow(row)`: adds `paid_commission: 0, paid_tax: 0, payable_commission: net, payable_tax: tds, balance_commission: commission, balance_tax: tds`.
- `selectedTotals(rows, ids: Set): {commission, tds, net, count}`.
- `PAY_COLUMNS`, `STATEMENT_COLUMNS`, `SUMMARY_COLUMNS`: `{key, label}[]` in the Spec's order and labels (S.No key `sno`).
- `ORDER_OPTIONS`: `{value, label}[]` with Task 1's `order_by` values and the Spec's labels.

- [x] **Step 1: Failing tests**

```js
test('months are clipped to the fiscal year', () => {
  const months = monthOptions({ start_date: '2026-07-17', end_date: '2027-07-16' })
  assert.equal(months.length, 13)
  assert.deepEqual([months[0].from, months[0].to], ['2026-07-17', '2026-07-31'])
  assert.deepEqual([months.at(-1).from, months.at(-1).to], ['2027-07-01', '2027-07-16'])
})

test('payRow shows net as payable and gross as balance', () => {
  const row = payRow({ commission: 950, tds: 190, net: 760 })
  assert.deepEqual([row.payable_commission, row.payable_tax, row.balance_commission, row.balance_tax], [760, 190, 950, 190])
})

test('selectedTotals adds only ticked rows without float drift', () => {
  const rows = [{ policy_id: 1, commission: 0.1, tds: 0, net: 0.1 }, { policy_id: 2, commission: 0.2, tds: 0, net: 0.2 }, { policy_id: 3, commission: 5, tds: 0, net: 5 }]
  assert.deepEqual(selectedTotals(rows, new Set([1, 2])), { commission: 0.3, tds: 0, net: 0.3, count: 2 })
})
```

- [x] **Step 2: Run** `cd survey-frontend && node --test src/lib/commissionPayment.test.js`. Expected: FAIL.
- [x] **Step 3: Implement.** Build dates from year/month numbers, never `toISOString()` (Nepal time zone would shift the day).
- [x] **Step 4: Run** again. Expected: PASS.
- [x] **Step 5: Stop for review.**

Done 2026-12-03. Rulings: `payRow` also adds `policy_bill` and `vat_bill` (both the invoice number) so the two columns have distinct keys. `SUMMARY_COLUMNS` is not in the Spec: S.No, Voucher No, Payment Date, Agent Code, Agent Name, Policies, Premium, Commission Amount, TDS, Net Paid.

---

### Task 5: Page and wiring

**Files:**
- Create: `survey-frontend/src/views/accounting/CommissionPayment.vue`
- Modify: `survey-frontend/src/router/index.js` (after `/accounting/ledger-report`), `src/lib/pageTabs.js`, `src/layouts/Workspace.vue` (lazy component map), `src/layouts/AppLayout.vue` (Accounting menu, after Manage Transactions)

**Interfaces:**
- Consumes: Tasks 1–3 endpoints and Task 4 helpers.

- [x] **Step 1: Build the page** on the layout and patterns of `LedgerReport.vue` (`AppCard`, `AppSelect`, `AppInput`, `printHtml`, `escapeHtml`, `exportExcel`).
  - Filters as in the Spec. Fiscal year defaults to the current one and fills the dates; Branch is fixed when `pinned_branch_id` is set.
  - **Pay Commission** loads the payable table with a header tick box, a read-only `Voucher Number: Auto Generated`, a Payment Date input (default today), and a totals line for the ticked rows. **Save** is disabled with nothing ticked or without `create accounting`, and while saving. On success toast the `voucher_no` and reload. On 422 show the server message.
  - **Preview** prints the ticked rows and totals, headed "Preview – not saved".
  - **View** loads the statement (or summary when Summarize Report is ticked) with totals, Print and Excel. Voucher Number applies to View only.
  - Changing any filter clears the table and the ticks, so a hidden row can never be saved.
- [x] **Step 2: Wire** route, tab title, component map and menu.
- [x] **Step 3: Verify build and tests:** `cd survey-frontend && npm run build && node --test src/lib/*.test.js`. Expected: build succeeds, no failing tests.
- [ ] **Step 4: Verify in the browser** against the dev server: pay two policies of one agent, see one voucher number, see both rows under View, see them gone from Pay Commission. Report anything that could not be exercised for lack of data.
- [ ] **Step 5: Stop for review.**

Steps 1-3 done 2026-12-04 (build and lint clean; only the 5 known Node-runner failures). Ruling: the menu entry was also added to `AppShell.vue` and `components/layout/Sidebar.vue`, which carry their own Accounting menus. Step 4 partly done 2026-12-04: the migration was run on `survey_2026_live` (owner approved), the queries run on MySQL, and the page was opened signed in: filters load, Pay Commission and View return empty lists, Month fills the dates. NOT exercised for lack of an agent premium voucher: table rows, ticking, Save, Preview, Print, Excel, Summarize with data. 

---

## Final review (2026-12-04)

Fixed: a picked voucher number now ignores fiscal year and date filters; a payment date outside every fiscal year is refused (error on `payment_date`).

Deferred minors:
- Default fiscal year hides last year's unpaid commission on the Pay list while refunds stay listed.
- A negative-premium endorsement that is not a refund gets empty Vat Bill / Vat Date.
- Premium column ignores product row settings and inward-summary synthesis.
- Statement drops a hard-deleted policy (inner join).
- Agent / officer dropdowns use the policy branch, rows use the invoice branch.
- All unpaid rows are built in PHP on every list and save.
- `vat_date` is taken from a UTC timestamp.
- Preview shows no payment date; summary Excel total has no policy count; summary ignores Order by.
- "Select all" with Agent "All" ticks several agents, which Save then refuses.
- Net-above-zero check compares floats; order list is duplicated.

Open for the owner:
- Resolved (owner, 2026-12-04): no commission was paid by manual voucher before this feature. The tax invoice voucher only books commission as owed.
- A refund on a never-collected policy is still deducted.

## Not in this plan

- Cancelling or deleting a saved commission voucher. A wrong save can only be undone in the database.
- Partial payments.
- Posting the Payment Voucher automatically.

## TODO (existing code)

- Manual vouchers cannot tag a party (`TransactionEntryController::validatedTransactions` drops `party_type` / `party_id`). A hand-entered commission Payment Voucher therefore clears the agent ledger head but is not attributed to the agent in the ledger report.
- The full API test suite already fails without this feature (319 tests with it: 14 failures, 61 errors, same set as untouched HEAD).
- Running the full suite rewrites the tracked file `survey-api/result.md`.
- `node --test src/lib/*.test.js` fails 5 files that are written for Vite/Vitest resolution (formulaEval, missingClassFields, policyPremiumSummary, scheduleLanguage, warrantyTemplateText). Task 5 step 3 should expect exactly those.
- `POST /api/subs-check` returns 500 on the local setup (seen in the browser console on any page load of this session).
