# Trial Balance

## Intent
Add the old system's Trial Balance, in the Ledger Group Summary layout.

## Approaches
- **A. Separate page reusing the Group Summary code (picked).** No database or API change.
- B. A mode on Group Summary: one menu item fewer, but the filters differ enough to confuse.

## Page
Accounting → Trial Balance (`/accounting/trial-balance`), `view accounting`.
Columns: Particulars, then DR / CR for Opening Balance, As of Period, Closing Balance; Grand Total.

| Filter | Behaviour |
|---|---|
| Show Header group only | Default on. Account types and their top-level groups only, with full totals. Off: the whole tree, and a ledger opens its lines |
| Do not show zero balance | Default on, as in Group Summary |
| by As of Date (default) | One date, default today. Period = start of that date's fiscal year to the date. A date in no fiscal year shows an error |
| by Range of Date | From and To, default the current fiscal year |
| Account Name | Optional ledger group, including its subgroups |

- **Balance check:** says whether Grand Total closing DR equals CR, else the difference. Only when no
  group is chosen and the user is not limited to a branch. It appears on screen, print and Excel.
- Print and Excel output what is on screen, with the filters in the heading.
- Branch users see only their branch.

## Non-goals
Show FCY Ledger Only (bank accounts are NPR only), a Branch filter, closing entries.

## Constraints
No commits.
