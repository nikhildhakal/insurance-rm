# Policy Expiry Tracking Implementation Plan

Spec: docs/superpowers/specs/2026-11-30-policy-expiry-tracking-design.md
Execution: inline, no commits (not requested). Dev database is not migrated or written.

Owner clarifications at approval: renewal shows only the net values (no add/refund breakdown);
the refund row-pick UI is deferred.

- [x] 1. `app/Services/Rollup/{FormFieldAnalyzer,FormulaEvaluator,PolicyRollupService}.php`, migration
- [x] 2. Test over every class (add, refund, renewal through the real endpoint) writing `result.md`
- [x] 3. Rules settings API; `renewPolicy` integration
- [x] 4. `PolicyExpiryService`, list API, notice rules API, daily command, notification, tests
- [x] 5. Frontend: expiry page, two settings tabs, sidebar, route, notification click, renewal warning
- [x] 6. Verify: targeted tests, frontend build

Decisions
- Refund table rows are removed only on an exact match of their non-calculated values; otherwise flagged.
- Tables with fixed default rows combine by row position; other tables append rows.
- Unpublished class: renewal copies the source, does not combine, returns a warning.
