# Policy Expiry Tracking & Renewal Notice: design (draft, awaiting approval)

## Intent
Branches see which policies are about to expire, get notified at configurable points
(for example 30 and 15 days), and jump from the notification to the highlighted policy.

## Approaches
| | How | Trade-off |
|---|---|---|
| **A (recommended)** | Live query on `policies`; daily command sends notifications; small tables for rules and send log | Always current, little new data. Sum insured is resolved in PHP per page |
| B | Nightly-built `policy_expiry_tracking` table | Faster at large volume, but stale after endorsements and needs sync code |
| C | Work out reminders when a user logs in | No scheduler needed, but reminders are late or missed |

## One row per policy
A row is a **policy chain** (same `policy_number`: fresh/renewal plus endorsements), not a DB row.
- Only approved (`verified_at` set), not deleted, with a policy number.
- Client, expiry date and details come from the latest approved document in the chain.

### Roll-up rules (replaces key-name guessing; also drives sum insured and premium)
Form fields stay as they are. Each field gets one rule, set on the settings page below:

| Rule | Renewal value | Additional / refund starts at | Examples |
|---|---|---|---|
| Add/Deduct | fresh + additional - refund | 0 | passengers, driver count, declared value |
| Recalculate | form formula run on the rolled-up values | from its own inputs | driver / passenger / total accidental sum insured |
| Latest | newest non-empty value | copied | vehicle no, bank, address |
| Keep (default) | original value | copied | rates, per-person cover, cubic capacity |

- Rules are pre-filled (a field with `derivedFrom` or a formula `defaultValue` is Recalculate);
  money and count fields that cannot be classified are flagged for review.
- Tables: additional policies hold **only new rows**; renewal appends them. Refund rows must identify
  the row they remove (to be specified).
- Only approved documents of the policy's own chain count.
- A refund cannot take an Add/Deduct field below zero.
- Renewal stores which documents contributed to each value.
- One shared `PolicyRollupService` serves renewal, additional/refund creation and the expiry page.

Example (motor): fresh 40 passengers, additional 10 -> renewal 50; fresh 40, refund 10 -> renewal 30.
Accidental sum insured = count x per-person setting; total = driver + helper + passengers.

Expiry page: Previous Sum Insured = signed sum of the saved document amounts; Renewal Notice Sum Insured =
recalculated from rolled-up values at current settings. They differ only if rates or settings changed,
and the page marks that. Each total is shown under its field label.
Premium columns: signed chain premium before VAT and stamp (**to confirm**).

### Current defects this fixes (from code reading, not reproduced)
1. Renewal without an ownership transfer sums every policy of that client and product, not just the chain.
2. Additional/refund reset only a few fixed keys; `passenger_*` and the accidental fields keep the original values.
3. Table rows are added by position.

Existing additional/refund policies may hold copied values: produce a review list, no automatic changes.

### Policy Status (computed, not stored)
First match wins:
1. Cancelled: approved `cancellation_policy` or `credit_note_generated_at` in the chain
2. Renewed: approved `renewal_policy` child (`parent_policy_id`)
3. Renewal in progress: unapproved renewal child
4. Expired: `policy_period_to` < today
5. Expiring soon: days left <= largest enabled rule
6. Active

## Column mapping
| Column | Source |
|---|---|
| Branch | `branch_id` → `branches.branch_name_english` |
| Fiscal Year | `fiscal_year_id` → `fiscal_years.fiscal_year` |
| Policy No / Document Number | `policy_number` / `document_no` |
| Department / Class | `departments.name` / `products.product_name` |
| Issued / Effective / Expiry | `issue_date_ad` (fallback `approved_at`) / `policy_period_from` / `policy_period_to` (AD) |
| Insured Name | `clients.c_name`, fallback `client_kyc_details.name_en` |
| Insured Contact | KYC `mobile_number`, then `phone_no`, then `clients.c_phone` |
| Bank Name | `policy_data.bank_finance`, fallback client of `bank_finance_client_id` |
| Care Of Name | `policy_data.care_of` → `clients.id` (+ `care_of_branch_name`) |
| Field Officer | `policy_data.development_officer` → **`users.id`** (not the `field_officers` table) |
| Agent (filter) | `policy_data.agency` → `users.id` (`policies.agent_id` once migrated) |
| Vehicle No | `policy_data.vehicle_registration_no.display` (string form also accepted); motor only |
| Motor Cover Type | `type_of_coverage`, fallback `Policy::typeOfCoverageFrom()`; motor only |
| Remaining Days (added, after Expiry Date) | `policy_period_to` - today, whole number, negative once expired |
| Previous Sum Insured | See roll-up rules |
| Previous Premium | Chain total of `policy_summary.premium_total.amount` (before VAT and stamp) |
| Renewal Notice Sum Insured | See roll-up rules |
| Renewal Notice Premium | Same chain premium (**to confirm**) |
| Action | View policy, Renew (existing flow, 60 days or fewer) |

## Settings tab: Endorsement & Renewal
Underwriting -> Settings, super admin only. Select Department, then Class.
- Lists the sum insured totals (auto-detected from `derivedFrom` / formula `defaultValue`) and, under each,
  the input fields that determine it. Other fields can be added.
- Input fields: choose Add/Deduct, Latest or Keep. The sign comes from the policy type, never chosen per field.
- Calculated fields: Recalculate, read-only, formula shown.
- "Show on expiry page" marks the sum insured totals.
- Preview: pick a policy, see fresh, endorsements and renewal result before publishing.
- Draft / Published, versioned; changes logged in Setup History; included in settings export/import.
- Class without published rules: renewal copies the original, does not combine, and warns "needs review".
- Form changes that remove or add a referenced field return the class to review.

Tables:
- `policy_rollup_settings`: product, version, status, published_by, published_at
- `policy_rollup_field_rules`: setting, field_key, table_key, rule, show_on_expiry, sort order
- `policy_rollup_traces`: policy, setting version, field_key, source policy, operation, amount

## Page
- Sidebar: Underwriting → "Policy Expiry Tracking", `/underwriting/policy-expiry`, permission `view policy`.
  Touches `Sidebar.vue`, `router/index.js`, `Workspace.vue`, `routePermissions.js`.
- Card 1, filters, in the sheet's order: Department, Class (depends on department), Branch (locked for
  branch users), Fiscal Year, Policy Expiry Month, Date Range (from, to), Field Officer, Agent,
  Policy Status, Sort By (Document Number / Expiry Date). Month and range apply to the AD expiry date.
- Card 2, table, in the sheet's order: S.N, Branch, Fiscal Year, Policy No, Document Number, Department,
  Class, Issued Date, Effective Date, Expiry Date, Remaining Days, Insured Name, Insured Contact,
  Bank Name, Care Of Name, Field Officer, Vehicle No, Motor Cover Type, Previous Sum Insured,
  Previous Premium, Renewal Notice Sum Insured, Renewal Notice Premium, Policy Status, Action.
  Dates in AD. Server-side pagination, horizontal scroll, Excel export.
- Default view: expiry date ascending, not cancelled or renewed.
- `?policy_id=` loads the page containing that policy, bypassing other filters, scrolls to and highlights the row.

## API
- `GET policy-expiry` (filters, sort, pagination, `policy_id`), branch scoped with `pinnedBranchId()`.
- `GET policy-expiry/filters` (officer and agent options; reuse existing lookups for the rest).
- `GET|POST|PUT|DELETE policy-expiry/notification-rules`, super admin only.
- Shared `PolicyExpiryService` holds chain, status and column resolution for page and command.

## Settings tab
Underwriting → Settings → **Policy Expiry Notice** (super admin only), added to the tabs in `SettingsManagement.vue`.
- Any number of rules: days before expiry (unique), title, message with placeholders
  `{client}`, `{policy_no}`, `{expiry_date}`, `{days}`, `{branch}`, enabled.
- Seeded: 30 and 15 days.

## Notifications
- Tables: `policy_expiry_notification_rules`; `policy_expiry_notification_logs` unique (`policy_id`, `rule_id`).
- Command `policy:send-expiry-notices`, daily at 08:00, with `--dry-run`.
- Matches chains with 0 <= days left <= rule days, not cancelled or renewed.
  If several rules are due and unsent, send only the smallest and log the others as skipped.
  This covers missed runs and late approvals without duplicates.
- Recipients: enabled `branch_office` users whose `branch_id` = the **policy's** branch, plus all enabled `super_admin` users.
- Database notification with `route: /underwriting/policy-expiry`, `policy_id`.
  `AppShell.vue` `openNotification` currently forwards only `claim_id` / `client_id`; add `policy_id`.

## Findings that affect delivery
1. No `schedule:run` cron or `schedule:work` found in the repo or this user's crontab. Needed on each server (and a compose service).
2. 11 migrations are pending locally, including `policies.agent_id`, which approval code already writes.
3. 3 of 7 `branch_office` users have no `branch_id`: they get no notices, and are not branch restricted.
4. 12 approved policies, earliest expiry 2027-07-16: testing needs back-dated test data (test DB).
5. 383 of 397 policies are drafts and will not appear.

## Phases
0. Roll-up rules, `PolicyRollupService`, renewal and endorsement fixes, tests (motor, table product, refund).
1. `PolicyExpiryService` + list API + feature tests (status, chain, branch scope, columns).
2. Page, sidebar, route, highlight.
3. Rules table, API, settings tab.
4. Command, notification, click-through, scheduler setup.


## Out of scope
SMS/email to the insured, printable renewal notice (PDF).

## To confirm
1. Premium columns = signed chain premium (no recalculation).
2. How a refund identifies the table row it removes.
