# Policy voucher accounting — schema design

**Status:** approved approach (2026-11-29). Scope: migrations + models only; posting/receipt functionality to be discussed separately.

## Intent

Post accounting vouchers from policies into the existing account module
(`chart_of_accounts` → `transaction_entries` → `transactions`):

Voucher types are fixed by the client (seeded, can be renamed, never added/deleted).
Voucher numbers are `{CODE}-{Ymd}-{serial}`, one series per code and day; old vouchers keep `TX-`.

| Code | Voucher | Posting |
|---|---|---|
| PR | Premium voucher | auto |
| RV | Receipt voucher | auto |
| CR | Claim voucher | auto |
| RI | Reinsurance voucher | auto |
| JV | Journal voucher | manual |
| PV | Payment voucher | manual |
| BRV | Bank reconciliation voucher | manual (default on the reconciliation screen) |

Policy postings (from the accountants' sheets):

| Voucher | Trigger | Shape |
|---|---|---|
| PR | tax invoice generated | Party Dr total receivable; class premium income heads (base / third party / RSD-MD-ST), other income, VAT payable, policy stamp Cr; agency commission expense Dr; TDS on commission Cr; agent account Cr net commission |
| RV | premium collected | Deposit bank ledger Dr per payment; client deposit (adjusted) Dr; party Cr; misc income (rounding) |
| PR (reversed) | credit note generated for a refund / cancellation policy | premium mapping with sides reversed; no stamp duty |
| PV (manual) | refund paid | Party Dr; bank/cash Cr |

The Premium Mapping and Collection Mapping sheets define which ledger head each premium component posts to, per insurance class (= `departments`).

## Decisions

1. **Party accounts are sub-ledger tags, not per-party ledgers.** One control ledger
   (e.g. Premium Receivable, Agent Payable) in the chart of accounts; each
   `transactions` line carries a polymorphic `party_type`/`party_id` (Client, agent User,
   later vendor/reinsurer). Party statements = filter lines by party.
   Rejected: one chart-of-accounts row per client/agent (floods the chart).
2. **Head mapping lives in a table, `account_head_mappings`.** Row = voucher type ×
   component × department (null = all classes) → chart of account + side (debit/credit),
   with optional `party_role` (`client`/`agent`) telling posting to tag the line.
   Rejected: one FK column per head on `departments` (~12+ columns, migration per new head).
3. **Vouchers link to their policy** via `transaction_entries.policy_id`. Refund/cancellation
   endorsements are their own `policies` rows, so one FK covers all four vouchers.
4. **`transaction_entries.vendor_id` becomes nullable** — policy vouchers have no vendor.
5. **Agent snapshot on the policy:** `policies.agent_id` → `users` (the agent *user* picked on
   the policy form, `policy_data.agency`), set at approval so later changes don't retarget old
   commission; endorsements keep the parent's agent. Agency type (commission/TDS rates) is the
   user's Agents → Type of Agency. The `agents` table is not used (no screen, no route).
6. **No global morph map.** `client_addresses` already stores FQCNs for `Client`; enforcing
   aliases would break those rows. `party_type` stores the class name too.

7. **Voucher type is fixed once numbered** — editing a voucher cannot change its type (the
   number carries the code); delete and re-create instead. Manual entry offers only JV/PV/BRV.

## Not in this change (left for the functionality discussion)

- Posting service, approval hook, receipt entry, refund flow.
- Seeding insurance ledger heads and default mappings
  (data — needs the real account codes).
- Receipt metadata (payment mode, cheque no.).
- Uniqueness of a mapping row is enforced in the app: MariaDB unique keys treat
  `department_id = NULL` rows as distinct.
