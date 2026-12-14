# Bank statements and reconciliation

Deploy the backend and frontend together. Back up the database before changing the existing float journal amounts to `decimal(18,2)`; review existing amounts with more than two decimal places and unbalanced legacy vouchers before migration.

From `survey-api`, run:

```sh
composer install --no-interaction
php artisan migrate
php artisan db:seed --class=PermissionSeeder
```

The seeder is additive: administrators receive view/manage/close permissions; accountants receive view/manage. Grant `close bank reconciliation` separately to the people allowed to close and reopen periods. Users should sign in again or refresh their session to see new permissions. Reconciliation endpoints require view permission plus the permission for the requested action.

Build the frontend with `npm run build` from `survey-frontend`.

## Workflow

1. Register each real bank account under **Accounting → Bank accounts**. Choose its own asset COA. The existing Bank Management directory supplies institutions.
2. Set an NPR opening balance and a start date. The opening must exactly equal the ledger balance before that date. Save inactive while preparing balanced opening entries if necessary. Older history is outside matching; opening-history changes are blocked after a statement exists.
3. Create the first statement from the start date. Later statements must be contiguous and use the preceding closing balance. Finish the current statement before starting another.
4. Add manual lines or download the CSV template and upload CSV/XLSX (one worksheet, maximum 5 MB / 10,000 lines). Header order: `transaction_date,reference,description,amount,running_balance`. Use YYYY-MM-DD text dates and signed decimal amounts, positive for receipts and negative for payments. XLSX formula cells are not evaluated. Preview validates rows and totals; commit reparses and validates independently. The original upload is stored on the private `local` disk.
5. Select statement and bank-ledger lines to match. Groups support one or several complete lines on each side with the same sign and totals within NPR 0.01. Suggestions require an equal signed amount and dates within seven days, ranked by exact normalized reference then date proximity. Review and confirm each suggestion.
6. For bank fees, interest, or other missing journal entries, create a voucher from the statement line. Choose client/vendor, transaction type, and balancing counterparts. Voucher creation and matching commit together.
7. Close when all included lines are matched, the statement ties, and the reconciliation difference is within NPR 0.01. Outstanding book entries carry forward. Closed totals and outstanding snapshots remain fixed when entries clear later.

Imported lines cannot be rewritten or removed. Exclude an incorrect line with a reason and add a corrected manual line; exclusions do not bypass balance checks. Manual running balances, if supplied, must agree in date/ID order at closing. Unmatching and reopening require a reason and are audited. Only the latest statement can reopen; a later open draft must first be unmatched and discarded. Discarding archives all lines and voided groups in the immutable account event history and retains the private source file.

Matched vouchers cannot be edited or deleted. Reopen the relevant closed periods and unmatch first. Old journal rows are soft deleted during corrections so match history remains available. Journal amounts now serialize as decimal strings. Closed bank periods also reject backdated new postings. Bank transfers reconcile each bank leg independently.

## Verification

```sh
php artisan test --filter=BankReconciliationTest
```

This suite explicitly creates a fresh SQLite in-memory connection and runs only its accounting dependency migrations. It does not use the application database configured in `phpunit.xml`. Production row locks use a consistent COA-first order; all account setup, journal writes, and reconciliation writes use that lock. Voucher serial numbers are reserved per date in a database transaction.

From `survey-frontend`, run the isolated UI checks (mocked API; no accounting data is changed):

```sh
npx playwright test --config=playwright.reconciliation.config.js
npm run build
```

XLSX imports are parsed and validated by Laravel using PhpSpreadsheet. The existing frontend ExcelJS dependency is available for future XLSX templates or report exports; it does not replace backend import validation. The current download is a CSV template compatible with Excel.
