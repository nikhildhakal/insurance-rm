# Claim registration: fill from policy number

## Intent
Registering a claim should not require retyping what an existing policy and its client already hold.

## Behaviour
- Policy Number is the first field. Lookup runs on blur / Enter.
- **Found:** show customer name, code, address, phone, email read-only; Department and Class are filled and locked. Loss Type is hidden (defaults to "Automobile" for Motor).
- **Not found:** show "not found", show the manual customer fields, and let the user pick Department, then Class (only that department's products).
- Changing the policy number clears everything filled from the previous one.
- Remaining inputs in both cases: Claim Type, Damage, Estimated Loss, Documents, Remarks.
- Applies to all three users of `RegistrationForm.vue`: Claims, Surveyor Deputation, Claim Note list.

## Backend
- New `GET /api/claim-registration/policy?policy_number=` returning `policy_id`, customer fields, department and class.
  - Exact match on `policies.policy_number`; approved (`verified_at` set), not deleted; latest by id.
  - Drafts and unapproved policies count as not found.
- New `GET /api/claim-registration/options`: enabled departments with their enabled products.
- Both, and `POST /api/registration`, require `auth:sanctum` and `create claim|create deputation`.
- `POST /api/registration`:
  - With `policy_id`: server takes client, policy number, department and class from the policy. No new client. Submitted customer fields are ignored.
  - Without: manual fields validated as today; department and class must exist and belong together.
  - Email optional in both cases; phone and address optional when `policy_id` is used.
  - Loss type optional; server defaults it for Motor, otherwise uses the department name.

## Data
- Migration: nullable `policy_id` on `claim_policy_details`, FK to `policies`, null on delete.
- Also fill `period_cover_start`, `period_cover_end`, `sum_insured`, `vehicle_number` from the policy when present.
- Keep `claim_policy_details.claim_id` and `claims.policy_detail_id` both set.
- `claims.department` / `claims.class_code` store `departments.code` / `products.short_form` for new claims.
- Claim number keeps its current layout, using those codes.

## Non-goals
- Backfilling old claims (including the 116 with empty `policy_detail_id`).
- Changing the claim number layout or enforcing its uniqueness.
- Changing the claims list, reports, or the policy module.

## Approaches
- **A (chosen):** claim-specific lookup; server derives data from `policy_id`. One more endpoint, but exact and tamper-proof.
- **B:** reuse `policy/fetch-by-number`. Less work, but matches any value in `policy_data`, needs `view policy`, and trusts the browser.

## Tests
Feature tests: lookup (found, unapproved, missing, shared number picks latest); registration with `policy_id` reuses the client and links the policy; manual path still works; unauthenticated is rejected.
