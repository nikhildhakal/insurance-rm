# Numbering on policy approval

**Why:** the policy list must show which number identifies a record after approval.

| Record | Document No. | Endorsement No. |
|---|---|---|
| Any draft | existing draft number, with the draft code | empty |
| Approved fresh / renewal | equals the policy number | empty |
| Approved endorsement (all five) | hidden (kept in the database) | `branch/dept/class/PREFIX/03/seq/FY` |

- Policy No. of an endorsement stays the parent's number.
- Prefixes ADD, REF, CAN, OWN, NIL are editable in Settings > Numbering System > Endorsement Types.
- One endorsement sequence per department, class and fiscal year.
- Credit notes reuse the endorsement number.
- `policies:apply-approved-numbers` updates records approved earlier.

**Approaches:** erasing `document_no` for endorsements was rejected because editor, tax invoice, receipt and credit note screens look records up by it. A new `endorsement_no` column with the draft number hidden in the list was chosen.
