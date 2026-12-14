# Survey App — Architecture & Optimization Plan

> Purpose: a step-wise, checkbox-driven backlog for fixing the structural issues found while debugging the formula/table-field system. Written so any engineer (human or LLM) can pick up a single unchecked item, find the exact file/function, and act without re-deriving context.
>
> Repos: `survey-frontend` (Vue 3), `survey-api` (Laravel 11 / PHP 8.3)
> Last updated: 2026-09-24

---

## How to use this file

- Work top to bottom by priority number. Within a priority, subtasks are ordered by dependency (earlier subtasks unblock later ones).
- Each task has: **Why**, **Where**, **What to do**, **Definition of Done**.
- Check the box only when Definition of Done is met and manually verified on at least 2 products (one table-field product, one non-table-field product) in staging.
- If a task references a file/function that has since moved, `grep -rn "<function name>"` first and update the path in this doc.

---

## Priority 1 — Formula Engine Consolidation

**Why:** The formula system (`@field`, `#formula`, `$row` tokens) is implemented as regex-driven string manipulation spread across 4+ functions, each with its own slightly different fallback/edge-case handling. This caused the Sum Insured bug (row-index-dependent formula binding) and the Government Subsidy bug (percent-detection missed formula-referenced tiers). New formula types will keep breaking in new ways until this is unified.

- [done] **1.1 Inventory all formula evaluation entry points**
  - Where: `src/composables/useCalculationSheet.js`, `src/composables/usePolicyTableFields.js`
  - What: List every function that parses/evaluates a formula string: `safeFormulaValue`, `customFormulaRateText`, `calculationRate`, `calculationAmount`, `savedFormulaValue`, `applyTemplateFormulas`, `recalcTableFormulaColumns`, `evaluateFormula` (`src/lib/formulaEval.js`), `evaluateDateAwareFormula` (`src/lib/dateFormula.js`).
  - DoD: A markdown table listing each function, its input format, its output format (number vs display string), and which UI surface calls it.

- [done] **1.2 Design a single formula AST/parser module**
  - Where: new file `src/lib/formulaEngine.js`
  - What: Replace regex-token-replace-then-`Function()`-eval with a real tokenizer → parser → evaluator. Must support: `@field` refs, `#formula` refs, `$N` row refs, `%` literals/expressions, ternary `? :`, and tier/fixed/lookup formula types as first-class evaluator nodes (not string branches).
  - DoD: `formulaEngine.evaluate(expression, context)` returns `{ value: number, isPercent: boolean, displayText: string }` in one call — eliminating the need for separate `calculationRate`/`calculationRateText`/`customFormulaRateText` logic paths.

- [done ] **1.3 Migrate `useCalculationSheet.js` to the new engine**
  - Where: `src/composables/useCalculationSheet.js`
  - What: Replace `safeFormulaValue`, `customFormulaRateText`, `formulaRateValue` internals with calls to `formulaEngine`. Keep the exported function names/signatures the same so calling components (`CalculationManagementTable.vue`, `CalculationForm.vue`) don't need changes yet.
  - DoD: All existing Playwright/manual test cases (see Priority 4) pass unchanged.

- [done ] **1.4 Migrate `usePolicyTableFields.js` to the new engine**
  - Where: `src/composables/usePolicyTableFields.js` — `applyTemplateFormulas`, `recalcTableFormulaColumns`, `buildResolvedGlobalRows`
  - What: Same migration. This also lets you delete the `formulaKey(key)` shadow-property pattern (`__formula_<key>`) in favor of always reading the formula from `column.defaultValue` via the engine, with per-row/per-index override only when explicitly present.
  - DoD: Sum Insured (Banana product) and any other table-field product compute correctly for row 0, row N, on load, on Add Row, and after page refresh + edit.

- [done] **1.5 Delete now-dead fallback code**
  - Where: `usePolicyTableFields.js` — the `default_rows_formulas?.[0]` fallback added during the Sum Insured fix, and the `applyTemplateFormulas` per-row-index lookup chain, once 1.4 confirms the engine handles it natively.
  - DoD: `grep -rn "default_rows_formulas"` shows no more consumers than the config editor UI itself (`PolicyTableFieldEditor.vue`).

---

## Priority 2 — Fail Loudly, Not Silently

**Why:** Every bug this session ("row 1 stuck at raw formula text," "Sum Insured not recalculating after refresh," "department_code 500") was silent — no console error, no log, no user-facing signal. Debugging required manual screenshot-by-screenshot detective work each time.

- [done ] **2.1 Add a formula-config validator that warns in the UI**
  - Where: `src/components/policies/PolicyTableFieldEditor.vue`, `src/components/policies/StandardFormula.vue`, `src/components/policies/FormulaModal.vue`
  - What: When a formula field/column is saved with `defaultValue`/`custom_formula_expression` referencing a `@field` or `#formula` token that doesn't resolve against current `linkedFieldOptions`/`formulaOptions`, show an inline warning ("This formula references an unknown field") instead of silently saving.
  - DoD: Typing a formula with a typo'd token key shows a red inline warning before save.

- [done ] **2.2 Add dev-mode console warnings in the formula engine**
  - Where: `src/lib/formulaEngine.js` (once built in 1.2)
  - What: When a `#`/`@` reference fails to resolve, or a tier match returns nothing (no min/max range covers the value), `console.warn` with the field key, expression, and row index — gated behind `import.meta.env.DEV` so it's silent in production but loud for developers/interns testing locally.
  - DoD: Reproducing the original Sum Insured bug in dev mode produces a clear console warning identifying the unresolved formula.

- [done ] **2.3 Replace silent `undefined` array-key access in Laravel controllers**
  - Where: `app/Http/Controllers/Api/ProductController.php` (`withCodes`) and audit all other controllers
  - What: `grep -rn "\$data\['" app/Http/Controllers` and check every direct array index against validated/optional request data uses `??` or `array_key_exists`. The `department_code` bug (`Undefined array key`) is a pattern, not a one-off.
  - DoD: No controller throws `ErrorException: Undefined array key` under any valid-but-partial payload combination allowed by its FormRequest rules.

- [done ] **2.4 Turn PHP undefined-array-key warnings into hard 4xx errors, not 500s**
  - Where: `app/Exceptions/Handler.php` (or Laravel 11 equivalent bootstrap exception handling)
  - What: Ensure `ErrorException` from undefined-key access on request data returns a `422` with a clear message during local/staging, rather than a raw `500` — makes the class of bug in 2.3 visible immediately during QA instead of needing a stack trace read.
  - DoD: Submitting a payload missing an expected-but-nullable key returns a structured JSON error, never a bare 500.

---

## Priority 3 — Config Schema Validation for `policy_form_fields` / `schedule_settings`

**Why:** These are schemaless JSON blobs (`Product::$casts`) that encode business logic (fields, formulas, table structures) with zero validation. A field-builder typo (like `defaultValue: "autoload"` on a numeric field) or a structural mismatch (`default_rows` shorter than actual saved row count) silently corrupts behavior for every policy under that product.

- [ ] **3.1 Define a JSON schema for `policy_form_fields`**
  - Where: new file `app/Schemas/PolicyFormFieldsSchema.php` (or a `.json` schema file if using a validation lib like `opis/json-schema`)
  - What: Formalize the shape: field `value`/`label`/`control`/`type`/`defaultValue`, table field `columns[]`, `default_rows[]`, `default_rows_formulas[]`, `allowAddRow`. Encode type constraints (e.g., `type: "number"` fields' `defaultValue` must be numeric, a formula string, or null — never an arbitrary word like `"autoload"`).
  - DoD: Schema file exists and is unit-testable against known-good and known-bad fixtures (use the Banana Insurance config as a known-good fixture).

- [ ] **3.2 Validate on save in `ProductController::store`/`update`**
  - Where: `app/Http/Controllers/Api/ProductController.php`, `app/Http/Requests/StoreProductRequest.php` / update-equivalent
  - What: Before persisting `policy_form_fields`, run the schema validator. Reject with a 422 listing exactly which field/column is malformed.
  - DoD: Saving a field with `defaultValue: "autoload"` on a `type: "number"` field is rejected with a clear message, not silently stored.

- [ ] **3.3 Backfill-audit existing products for schema violations**
  - Where: one-off Artisan command, e.g. `app/Console/Commands/AuditPolicyFormFields.php`
  - What: Run the new schema validator (read-only) against every existing `Product.policy_form_fields` and print a report of violations (e.g., the two `"autoload"` defaultValue fields found this session).
  - DoD: Report generated; all flagged violations either fixed via Underwriting Settings UI or explicitly accepted as known-OK.

- [ ] **3.4 Same schema treatment for `schedule_settings` / rate rule config**
  - Where: `app/Models/Product.php` (`schedule_settings` cast), `app/Models/PolicyRateRule.php`
  - What: `custom_formula_expression`, `rate_formula_type`, `formula_config.tiers[]` shape validated the same way.
  - DoD: A malformed `custom_formula_expression` (e.g. referencing a `#formula_key` that doesn't exist in `formulaOptions`) is rejected at save time in the Formula Builder, not discovered later in a live policy.

---

## Priority 4 — Regression Test Coverage

**Why:** You explicitly flagged this risk yourself: a shared composable change for one product (table fields, calculation sheet) can silently break another product. This already happened — `usePolicyTableFields.js` is shared across every table-field product.

- [ ] **4.1 Stand up staging environment**
  - Where: `staging.survey.volcussoft.com`, isolated DB, seeded with realistic multi-product data
  - What: (Already planned/in progress per earlier discussion — track here for completeness.) Auto-deploy on merge to `develop`.
  - DoD: A change merged to `develop` is live on staging within minutes, against isolated data, with zero effect on `survey.volcussoft.com` production.

- [ ] **4.2 Vitest unit tests for `useCalculationSheet.js`**
  - Where: new `src/composables/__tests__/useCalculationSheet.spec.js`
  - What: Test `calculationRateText`, `calculationAmount`, `customFormulaRateText` against fixture rows covering: direct-value rules, tier/range rules, tier rules referenced via `#formula` token combined with a `$row` reference (the exact Government Subsidy case that broke), and default-value rules. Assert both the numeric rate and the display text.
  - DoD: A test exists that would have caught the Government Subsidy blank-rate bug and the Sum Insured row-index bug, and it fails on the pre-fix code (verify by temporarily reverting).

- [ ] **4.3 Vitest unit tests for `usePolicyTableFields.js`**
  - Where: new `src/composables/__tests__/usePolicyTableFields.spec.js`
  - What: Test `applyTemplateFormulas` + `recalcTableFormulaColumns` against: row 0, row N (N > `default_rows.length`), `allowAddRow: true` vs `false`, and the Add Row code path (`emptyTableRow` + `applyTemplateFormulas`) matching the load/sync code path.
  - DoD: Test suite would have caught the "row 1 stuck, row 2 works" bug.

- [ ] **4.4 Playwright end-to-end smoke test per product**
  - Where: new `tests/e2e/policy-calculation.spec.ts` (or wherever existing Playwright config lives — confirm path)
  - What: For each product category (motor, agriculture/banana, marine, etc.), load a policy, edit a linked field (e.g. Variable Cost), save, reload, and assert the derived field (Sum Insured, Net Premium) matches an expected value.
  - DoD: One passing E2E test per product family; CI runs this on every PR into `develop`.

- [ ] **4.5 Wire tests into CI**
  - Where: `.github/workflows/*.yml` (create if absent)
  - What: Run `4.2`–`4.4` on every PR. Block merge on failure.
  - DoD: A PR that reintroduces the Sum Insured or Government Subsidy bug fails CI automatically.

---

## Priority 5 — Recalculation Concurrency Bug

**Why:** `isRecalculating` is a single global boolean lock guarding table-field recalculation for the _entire app_, not per-field. This is a plausible cause of "row 1 doesn't update, row 2 does" class bugs beyond the ones already fixed, and will resurface as more table fields are added.

- [ ] **5.1 Make the recalculation lock per-field**
  - Where: `src/composables/usePolicyTableFields.js` — `isRecalculating`, `recalculationCounts`
  - What: Replace the single module-level `isRecalculating` boolean with a `Set<fieldKey>` or `Map<fieldKey, boolean>`, keyed the same way `recalculationCounts` already is (`${field.value}_${field.control}`).
  - DoD: Editing two different table fields in rapid succession never causes one to silently no-op due to the other holding a global lock.

- [ ] **5.2 Add a max-recalculation safety test**
  - Where: `src/composables/__tests__/usePolicyTableFields.spec.js` (extends 4.3)
  - What: Construct a circular formula reference (A depends on B depends on A) and assert `MAX_RECALCULATIONS` cuts it off cleanly with a dev-mode warning (per 2.2), not a silent return of stale data.
  - DoD: Test passes; circular refs no longer fail silently.

---

## Priority 6 — Data Model / Validation Consistency

**Why:** Smaller but real bugs from real uniqueness/soft-delete assumptions not matching the actual business rule.

- [ ] **6.1 Decide product-name uniqueness scope**
  - Where: `app/Http/Requests/StoreProductRequest.php`, `app/Http/Requests/UpdateProductRequest.php` (confirm filename), migration for `products` table unique index
  - What: Decide: should `product_name` be unique per-`department_id`, or globally? Encode that decision as `Rule::unique('products','product_name')->where('department_id', $departmentId)->whereNull('deleted_at')` if per-department, or leave global if intentional — but document the decision here.
  - DoD: Validation rule and DB-level unique index (if any) agree with each other and with the documented decision.

- [ ] **6.2 Audit all soft-delete-aware unique rules**
  - Where: `grep -rn "Rule::unique" app/Http/Requests`
  - What: Confirm every uniqueness rule that should allow reuse after soft-delete has `->whereNull('deleted_at')`, consistent with the `product_code`/`product_name` fix already applied.
  - DoD: No `Rule::unique(...)` call is missing the soft-delete scope unless intentionally global.

- [ ] **6.3 Audit frontend duplicate-check logic against backend truth**
  - Where: `src/components/products/Products.vue` (`duplicateProduct`/`duplicateScope`, lines ~225–260)
  - What: Confirm the frontend's pre-submit duplicate check queries the same soft-delete-aware, correctly-scoped data as the backend validation — not a stale/cached product list — so the two layers never disagree (as investigated this session).
  - DoD: Frontend duplicate warning and backend validation error are always consistent for the same input.

---

## Priority 7 — Access Control for Contributors (Interns)

**Why:** Already discussed and planned; tracked here so it's part of the same living document.

- [ ] **7.1 Branch protection on `optimized_v1`**
  - What: Require PR + review; only trusted team members bypass (if GitHub tier supports it) or interns are walled into a separate `intern` branch entirely (GitHub Free plan).
- [ ] **7.2 Extract a scoped starter repo for intern-facing components**
  - What: `git subtree split` (or `filter-repo`) of `App.vue`, `main.js`, `AppLayout`, and the specific Vue/API components interns will build, into a standalone repo.
- [ ] **7.3 NDA / IP agreement signed before any repo access is granted**
- [ ] **7.4 Interns work against synthetic/seeded data only, never production insurance data**
- [ ] **7.5 Manual port + review of intern PRs into `optimized_v1` via your normal `feature/*` → `develop` → staging → CI pipeline**

---

## Appendix — Bugs Fixed This Session (for regression-test reference)

Use these as the seed fixtures for Priority 4's test suite.

1. **Sum Insured (Banana Insurance, table field):** Row index > `default_rows.length` never received a formula binding (`applyTemplateFormulas` only checked `default_rows_formulas[rowIndex]`). Fixed with column-level `defaultValue` fallback in `recalcTableFormulaColumns`.
2. **Add Row skipping formula binding entirely:** `addTableFieldRow` in `PolicyManagement.vue` never called `applyTemplateFormulas` before `recalcTableFormulaColumns`. Fixed by exporting `applyTemplateFormulas` and calling it in `addTableFieldRow`.
3. **Government Subsidy (tier/range formula) rate blank in Risk & Premium Calculation:** `customFormulaRateText` in `useCalculationSheet.js` had an early-return guard (`hasRowReference && !hasPercentAnywhere`) that didn't account for a referenced `#formula` itself being percent-type when combined with a `$row` reference. Fixed by hoisting `referencedFormulas`/`hasPercentFormula` above the guard.
4. **Government Subsidy rate not persisted to `/api/policies` payload:** Display fix (#3) only affected `calculationRateText`, not the numeric `row.rate` used for the save payload. Fixed in `emitCalculatedRows` (`CalculationManagementTable.vue`) to parse the display text into a numeric rate for `custom_formula` rows, and in `onCalculationRows` (`PolicyRiskPremiumStep.vue`) to copy it into `riskPremium`.
5. **`department_code` 500 error on product create:** `withCodes()` in `ProductController.php` accessed `$data['department_code']` directly without a nullable-key guard. Fixed with `($data['department_code'] ?? null)`.
6. **Misleading "already exists" duplicate warning:** Traced to a genuinely different, non-deleted product in another department (correct behavior) — but surfaced the missing per-department uniqueness-scope decision (see Priority 6.1).
7. **"autoload" console warning:** A misconfigured `defaultValue: "autoload"` on a `type: "number"` field (Technician's Contact No.) — not a code bug, a data/config bug, motivating Priority 3's schema validation.
