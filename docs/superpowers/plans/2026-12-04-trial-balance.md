# Trial Balance Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A Trial Balance page in the Ledger Group Summary layout.

**Architecture:** Frontend only. It calls the existing tree and ledger endpoints through `useLedgerReport`; header-only trimming and the balance check are pure helpers.

**Tech Stack:** Vue 3, `node --test`, `AppTable`.

**Spec:** `docs/superpowers/specs/2026-12-04-trial-balance-design.md`

## Global Constraints
Never commit. Confirm before each task. No API or database change.

## Review Focus
1. As-of date on the first day of a fiscal year: From equals To (Task 1 test).
2. Float totals that differ by residue must read as balanced (Task 1 test).
3. Header-only totals equal the full tree's totals (Task 2 browser check).
4. Switching mode or checkboxes without View must not change what is shown (Task 2 browser check).

---

### Task 1: Helpers

**Files:** Modify `survey-frontend/src/lib/ledgerReport.js`, `ledgerReport.test.js`.

**Interfaces (produces):**
- `headerRows(report): Array<row>`: `treeRows` shape, types (level 0) and their direct groups (level 1), none expandable, plus `Grand Total` as `treeViewRows` adds it. Name it `headerGroupRows` to avoid confusion with `tableHeader.js`.
- `asOfPeriod(years, date): {date_from, date_to} | null`: from the start of the fiscal year containing `date`.
- `balanceNote(total): string`: `'Balanced'`, or `'Out of balance by 12.00 (DR higher)'` / `(CR higher)`, comparing closing totals rounded to 2 places.

- [x] **Step 1: Failing tests:** nested report gives only levels 0 and 1 with unchanged amounts and a Grand Total; empty report gives `[]`; `asOfPeriod` for a mid-year date, the first day, and a date in no year (`null`); `balanceNote` for equal, `0.1+0.2` against `0.3`, DR higher, CR higher.
- [x] **Step 2:** `node --test src/lib/ledgerReport.test.js`. Expected: FAIL.
- [x] **Step 3: Implement** `headerGroupRows`, `asOfPeriod`, `balanceNote`.
- [x] **Step 4:** PASS.
- [x] **Step 5:** Stop for review.

### Task 2: Page and menus

**Files:**
- Create: `views/accounting/TrialBalance.vue`
- Modify: `composables/accounting/useLedgerReport.js`, `router/index.js`, `layouts/Workspace.vue`, `lib/pageTabs.js`, `components/layout/Sidebar.vue`, `layouts/AppLayout.vue`, `layouts/AppShell.vue`

**Interfaces:** `useLedgerReport` gains optional `treeRowsFor(report, collapsed)` (default `treeViewRows`) and `noteFor(report): string` (added to the heading). Other pages are unchanged. The page snapshots header-only and whether the check applies at View.

- [x] **Step 1:** Build the page per the spec; menu entry `Trial Balance` after Ledger Group Summary.
- [x] **Step 2:** `node --test src/lib/*.test.js` for the touched libs passes; `npx vite build` succeeds.
- [x] **Step 3: Browser check:** Grand Total matches Group Summary for the same range; header-only on and off give equal totals; both date modes; balance note; drill-down; Print and Excel; the other two report pages still load.
- [x] **Step 4:** Stop for review.
