# Nested ledger groups and Ledger Group Summary

## Intent
The client's chart has groups inside groups (Income → Revenue → Gross Premium Income → Direct
Premium Income → Fire Premium Income) and they want a group report with opening, as of period and
closing balances. Our sub types allow one level only.

Sources: the old system's Ledger Group Summary filter screen, a format sample, and a 20-second
video of the Income section.

## Approaches
- **A. Parent on `account_sub_types` (picked):** a sub type becomes a group that may sit in another
  group. Ledgers, vouchers and head mappings keep their links.
- B. New `ledger_groups` table: cleaner naming, but every ledger and screen has to be repointed.
- C. Hierarchy read from codes: no new column, but forces a coding scheme on the client.
- Renaming "Sub Type" only: cannot nest.

## Groups
Items marked *(call)* are proposals, not yet confirmed.
- `account_sub_types` gains `parent_id` (optional) and `sort_order` (optional).
- `chart_of_accounts` gains `sort_order`.
- Account type stays the top row. Depth below it is unlimited.
- A group may hold ledgers and groups together; they are listed in one sequence by
  `sort_order`, then code. Without any `sort_order` the order is by code. *(call)*
- A child group has its parent's account type; moving a group carries everything under it.
- A group cannot be placed inside itself or its descendants.
- A group that has child groups cannot be deleted. *(call)*
- The existing bank-ledger rule (must stay under active Assets) also applies when a parent moves.
- Group codes and names stay unique across the chart.
- Screens say "Ledger Group" instead of "Sub Type"; the setup screen gets Parent Group and Order.
  Database and API names stay. *(call)*
- Existing sub types have no parent and behave as before. We do not rearrange them automatically.

## Reports
Every group totals everything beneath it. DR and CR are added separately, as in the ledger report.
Selecting a group as Account Name includes its descendants.

**Ledger Report:** the same filters and drill-down; its tree follows the nesting.

**Ledger Group Summary** (new page under Accounting):

| Filter | Behaviour |
|---|---|
| From / To | Default to the current fiscal year |
| Branch | As in the ledger report, including the branch-user limit |
| Account Name | Optional group; empty = whole chart |
| Do not show zero balance | Default on. Hides ledgers and groups whose closing balance is zero; parent totals still include them. Off lists every ledger and group *(call)* |
| Show FCY Ledger Only | Only ledgers linked to a bank account whose currency is not NPR; totals cover those only |

- Columns: Particulars, then DR / CR for Opening Balance, As of Period, Closing Balance; Grand Total.
- Groups collapse and expand; all start expanded.
- Print and Excel output what is on screen, with the filters in the heading.
- Clicking a ledger shows its lines, as in the ledger report. *(call)*

## Constraints
- Deleted vouchers and replaced lines never count. `view accounting` for reports.
- Voucher Head Mapping and posting are unchanged.
- `AppTable` is reused. No commits.

## Non-goals
- Entering or importing the client's chart (separate job, once they send it as Excel).
- Nesting in the accounting dashboard and balance sheet; they stay as they are.
- Foreign-currency amounts or conversion.

## Open with the client
- The Assets, Liabilities and Expenses sections of their chart.
- How their report shows group totals and zero balances (the samples have no amounts).

## Left to the builder
API shape, the recursive tree helpers, tests.

## Changed after review (2026-12-04)

`Show FCY Ledger Only` is not on screen: bank accounts can only be NPR, so it could never list anything.
The API keeps `fcy_only` for when other currencies are supported.
