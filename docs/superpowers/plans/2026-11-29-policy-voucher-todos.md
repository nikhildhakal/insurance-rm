# Policy voucher accounting — todos

Design: `docs/superpowers/specs/2026-11-29-policy-voucher-accounting-design.md`.
Each step is small and shippable on its own. ❓ = needs a decision before starting.

## 0. Schema
- [x] Migrations: nullable `vendor_id`, `transaction_entries.policy_id`, `transactions.party_*`, `policies.agent_id`, `account_head_mappings`
- [x] Models + relations (`AccountHeadMapping`, party morph, policy/agent links)
- [ ] Commit
- [x] Run migrations on the local DB (staging still to do)

## 1. Groundwork (no posting yet)
- [x] **Null vendor safety** — voucher list, detail and dashboard recent vouchers show the policy's client + policy no. when there is no vendor; search matches policy no. and client name
- [x] **Seed transaction types** — client's fixed list: PR, RV, CR, RI (auto) and JV, PV, BRV (manual). Data migration; rename only, no add/delete; `TransactionType::PREMIUM_VOUCHER` etc. + `idForSlug()`
- [x] **Voucher numbering per type** — `PR-20261129-0001`, own series per code and day (`VoucherNumber` service); old vouchers keep `TX-`
- [x] **Manual entry limited to JV / PV / BRV**; type can't change after numbering; reconciliation screen defaults to BRV
- [x] **Fiscal year on vouchers** — `transaction_entries.fiscal_year_id` (`000009`, backfilled by date): set from the voucher date on create/update (date outside every fiscal year → 422); premium vouchers fall back to the invoice's fiscal year. Voucher list: Fiscal Year column + filter (defaults to the current year); form shows it read-only; fiscal years with vouchers can't be deleted
- [x] **Seed insurance ledger heads** — `PolicyAccountingSeeder`, our own codes (the client's sheets have none): sub types A.10–A.13, B.10, C.10–C.12, D.10–D.14; heads `{sub type}.{nn}`, per-class heads use a fixed class no. (Motor 01 … Health 10). 54 heads. Re-runnable; never renames or overrides
  - Run: `php artisan db:seed --class=PolicyAccountingSeeder` (not yet run on local/staging)
- [x] **Agent snapshot on approval** — `PolicyApprovalController::doApprove` sets `policies.agent_id` (→ `users`): endorsements/refunds/cancellations copy the parent policy's agent; fresh/renewal take the agent user picked on the policy (`policy_data.agency`)
- [x] **Backfill** `agent_id` — `2026_12_11_000008` repoints the column from the unused `agents` table to `users` and fills approved policies by the same rules (replaces the client-agent backfill in `000007`)

## 2. Head mapping setup
- [x] **Premium category on summary rows** — Summary settings tags each row Premium / Third Party / RSD/MD/ST / PA / Other Income (`AccountHeadMapping::PREMIUM_CATEGORIES`, = mapping `component`); saved policy summaries copy it from the product settings
  - Other Income = ownership transfer endorsement charge
  - [x] **Commission flag** per summary row (`commissionable`): agency commission is calculated on ticked rows; defaults to on for Premium only (sample voucher: 5% on base premium), changeable per row
  - Each category on one row only per product (API rejects duplicates; dropdown disables used ones)
  - Summary setup lives in its own "Premium Summary" tab after Formula Builder
- [x] **Mapping API** — `account-head-mappings` list / show / create / update / delete + `account-head-mappings/options` (voucher types, components, classes); `AccountHeadMappingRequest` validates component per voucher type, live ledger head, one row per component × class (incl. all-class); side and party tag come from `AccountHeadMapping::COMPONENTS`, not the request; accounting view/create/edit/delete permissions
  - Deleting a ledger head that a mapping uses is blocked (soft delete skips the FK)
- [x] **Mapping settings screen** — Accounting → Voucher Head Mapping (`/accounting/head-mapping`): tab per voucher type, class list with heads-set counts, one row per part (Dr/Cr, party tag, ledger head); class rows fall back to the all-classes head; saves on change
- [x] **Default mapping seeder** — same seeder: 54 rows (premium per class, third party / PA for Motor only, rest all-classes); "test deparment" gets only the all-class rows
- [ ] Include mappings in fiscal-year / policy settings sync if needed
  ❓ do mappings change per fiscal year?

## 3. Premium voucher
- [x] **Premium components extractor** — `PremiumComponentExtractor` (policy → `PremiumComponents`, amounts keyed by mapping component). Tagged summary rows credit their category; untagged rows are display only; if no row is tagged, Total Premium posts as Premium. VAT / stamp / total from the summary. Commission = % of Commission rows, TDS = % of commission, agent gets the rest. Fails with every reason when tagged rows + VAT + stamp ≠ total. Unit tests incl. the sheet example (19,786.50). All 13 local policies with a summary balance
  - Rates: Commission/TDS settings by fiscal year string + class + agency type
  - Agency type = the agent user's Type of Agency (Agents screen); if it's blank, rates must match across agency types or extraction fails with the agent's name
  - ❓ local commission settings have both `083-084` (5%) and `2083-084` (0%); fiscal years use `2083-084`
- [x] **Voucher builder** — `PremiumVoucherBuilder` (components + mapping → `VoucherLine`s): class row over all-classes row, zero lines skipped, negative amounts and `reverse` (refunds) flip sides, party lines tagged Client / agent User, narration = part label. Fails with every reason (missing head per class, missing party, Dr ≠ Cr). 9 unit tests; all 13 local policies build balanced vouchers. Errors share `PolicyVoucherException`
- [x] **Post on tax invoice** — `PremiumVoucherPoster`, called from `PremiumCollectionController::ensureTaxInvoice` (Generate Tax Invoice and premium collection) in the same transaction: one PR per policy (`PR-{Ymd}-{nnnn}`, dated the invoice day, narration names policy + invoice no.). A voucher that can't be built → 422 listing every reason, and no invoice. Skips refund/cancellation endorsements (step 6) and all-zero policies
- ~~Backfill command~~ — not needed (decided 2026-11-29); invoices generated before posting existed stay without a premium voucher
- ~~Show vouchers on policy view~~ — not needed (decided 2026-11-29)
- [x] **Lock policy vouchers** — vouchers with a policy or an automatic type (PR/RV/CR/RI) can't be edited or deleted (API 422 with reason; `posting_locked` / `posting_lock_reason`); list disables Edit/Delete with an "Auto-posted" note, form opens read-only

## 4. Party ledgers
- [x] **Client statement** — Accounting → Client Statement (`/accounting/client-statement`; API `accounting/client-statement`, `accounting/statement-clients`, view accounting; response key `party`): pick a client with ledger lines and a fiscal year (or all); one section per ledger (premium receivable, client deposit, ...) with opening balance, lines (voucher, policy, narration), running Dr/Cr balance and totals; deleted vouchers excluded
- [x] **Agent statement** — Accounting → Agent Statement (`/accounting/agent-statement`; API `accounting/agent-statement`, `accounting/statement-agents`): same screen and API as the client statement (`PartyStatementController`, `PartyStatement.vue`), lines tagged to agent users; each line shows policy and client
- [ ] **Policy outstanding** — premium receivable minus receipts, shown on policy

- [x] **Accounting dashboard** — deleted vouchers left out of every widget (trend, balance sheet, donut, net position); income less expenses shown as "Current Earnings" under equity so the balance sheet snapshot balances (no equity heads yet); recent vouchers show voucher no., newest first. Fiscal year filter (starts on the default year; cleared = this month): period widgets cover the year vs the previous year, the trend shows its months, balance sheet / net position as of its end or today

## 5. Receipt voucher
- [x] **Receipt voucher on premium collection** — `ReceiptVoucherPoster`, called from `PremiumCollectionController::store` in the same transaction (the app already records collections: one per tax invoice, split payments, deposit adjustment, ±Rs. 5 rounding). RV dated the collection date: Dr the "Bank (Deposit To)" ledger per payment (method / cheque in narration), Dr Client Deposit (adjusted), Cr Party Account for the invoice total, misc income for the rounding (Cr gain / Dr loss). Guarded by bank reconciliation periods; can't build → 422, nothing saved. Unit + end-to-end tested
  - Decided: debit the deposit bank, not per-method Revenue Cash/Cheque/Bank Advice heads (removed from the mapping by `000010`; the heads stay in the chart)
  - Decided: eSewa / Khalti payments also go to the deposit bank (no wallet ledgers)
- [x] **Client deposit (advance) vouchers** — `DepositVoucherPoster` from `DepositCollectionController`: deposit taken → RV (Dr deposit bank, Cr Client Deposit tagged to the client); refund → PV (Dr Client Deposit, Cr the deposit's bank, dated today — refunds record no date/bank). Vouchers carry `client_id` and `source_type`/`source_id` (`000011`) so they're locked and show the client in the voucher list / dashboard. Client Deposit ledger balance = deposit screen remaining
- [x] TDS on premium — decided: not posted by the auto receipt voucher. The part and its head (C12.01) stay in the mapping for manual vouchers

## 6. Refund / cancellation
- [x] **Refund / cancellation** → PR with every premium mapping side reversed, posted when the **credit note** is generated (`PolicyController::generateCreditNote` → `PremiumVoucherPoster::postCreditNote`); refund/cancellation policies (by `policy_type` or `endorsement_type`) never post on tax invoice. Works with positive or negative refund summaries. Matches the client's refund sheet (11,550 each side)
- [x] **No stamp duty on endorsements** — anything other than fresh/renewal (`Policy::isEndorsement()`, frontend `isStampExempt()`): the premium summary itself saves stamp 0 with `stamp_duty.exempt` (server and live summary), so the tax invoice, collection and voucher agree; `resolveStampDuty` / `resolveSummaryTotal` honour the flag on every invoice, receipt and schedule PDF. The voucher extractor also drops stamp for endorsements (covers older summaries)
- [x] **Refund payment** → PV posted with the credit note (`generateCreditNote` → `RefundPaymentPoster`, source `refund_payment`): Dr the Party Account head the refund voucher credited (tagged to the customer), Cr the bank picked in the credit note modal ("Refund paid from", optional cheque/reference). Amount = what the refund voucher left owing the customer; nothing posted when nothing is owed. No bank → 422, credit note not saved. Dated the save date; one per policy
- [x] **Agent commission clawback** — the reversed PR debits the agent's account, so it shows on the agent statement

## 7. Claim (CR) and reinsurance (RI) vouchers
- [ ] ❓ get the client's CR and RI voucher sheets (heads, triggers)

## 8. Later
- [ ] Agent commission payment voucher (agent payable Dr, bank Cr)
- [ ] Endorsement (additional premium) vouchers
- [ ] Reports: premium register, collection register, VAT sales book, TDS on commission
