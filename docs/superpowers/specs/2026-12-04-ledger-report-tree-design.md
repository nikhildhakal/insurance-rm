# Ledger Report: account tree, then vouchers

## Intent
Bring `/accounting/ledger-report` in line with the old system's Ledger Book: its filters and its
Opening / Period / Closing table, in the new layout with `AppTable`.

## Approaches
- **A. Tree first, then vouchers (picked):** covers both layouts; most work.
- B. Tree only: leaves Summary/Detail and Voucher Type with little purpose.
- C. Voucher lines only: least work, but doesn't match the old table.

## Filters
Items marked *(call)* are proposals, not yet confirmed.

| Filter | Behaviour |
|---|---|
| Fiscal Year | Defaults to the year covering today; fills Date from / to |
| Date from / to | Editable |
| Account Name | One searchable list of account types, sub types and ledgers. Optional; empty = whole tree *(call)* |
| Branch | `All` or one branch, matched on the voucher's policy. Vouchers without a policy show only under `All` |
| Voucher Type | `All` or one type. Narrows opening, period and closing alike *(call)* |
| Summary date wise / Detail voucher wise | Radio, default Detail. Controls the drill-down |
| Show Opening Balance | Checkbox, default on. Off hides the opening columns and the opening row; closing still includes it *(call)* |

A View button, plus Print and Excel for whatever is on screen.

## Tree
```
PARTICULARS              | OPENING BALANCE | AS OF PERIOD  | CLOSING BALANCE
                         |   DR   |   CR   |  DR   |  CR   |   DR   |   CR
▾ Income                 |
  ▾ Direct Premium       |
      Premium Income     |
```
- Account Type → Sub Type → Ledger. All expanded; rows can be collapsed *(call)*.
- A ledger's opening and closing are its net balance, placed in DR or CR.
- Parent rows add up their children column by column, as netting would hide one side *(call)*.
- Ledgers with no opening and no period lines are left out.
- A grand total row at the bottom *(call)*.

## Drill-down
Clicking a ledger swaps the tree for that ledger's table, with a Back button that restores the
tree without reloading *(call)*.
- **Detail:** the current columns (date, voucher no., type, party, particulars, description,
  cheque no., narration, debit, credit, balance). Voucher no. opens the voucher.
- **Summary:** date, debit, credit, running balance; one row per date.
- Opening and closing rows in both.

## Constraints
- Deleted vouchers and replaced lines never count (as now).
- `view accounting` permission only, including whatever fills the Branch list.
- `AppTable` gains a two-row grouped header and tree rows, both optional, so other pages are
  unaffected. Tables show all rows without paging, and column sorting is off.
- No commits.

## Non-goals
- Old `PartyStatementController`, party tagging on manual vouchers, adding a branch to vouchers.

## Left to the builder
API shape (tree totals and one ledger's lines), component and helper layout, tests.

## Branch restriction (added 2026-12-04)

Branch users (`User::pinnedBranchId()`) only see their own branch in the tree, drill-down and Branch filter; super admins are not limited.
