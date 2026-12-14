# Employee hierarchy and hierarchy-based leave approval

Date: 2026-12-07
Status: draft, awaiting approval

## Intent

HRM has no notion of who is above whom. Today any user with the `approve leaves`
permission (super_admin, admin, hr_admin) can approve any employee's leave, and
nobody else can. The organisation runs on positions over areas:

1. CEO
2. DCEO
3. Department Incharge
4. Province Incharge
5. Branch Incharge
6. Related branch & department staff

We first need a hierarchy setup (levels + who holds which post over which area),
then use it so a leave request is decided by the nearest incharge above the
employee instead of only by HR.

## Goals

- HR can configure hierarchy levels (name, rank, scope) in HR Settings.
- HR can assign employees as incharge of a level over an area (company, a
  department, a province, a branch).
- For any employee, the system resolves their leave approver automatically from
  their branch, the branch's province and their HR department.
- Incharges can see and decide the pending leave of the people they currently
  approve for, without needing the `approve leaves` permission.
- A transfer (branch/department change) changes the approver with no extra edits.
- A per-employee approver override exists for exceptions.

## Non-goals

- Multi-step approval (several levels each signing off). Single step, like today.
  The resolver walks the same chain, so multi-step can be added later.
- Notifications (email/push) to the approver.
- Using the hierarchy for anything other than leave (attendance, travel, org chart).
- Reworking branch/regional office master data.

## Anti-goals

- A leave that nobody can approve. There must always be a fallback (HR).
- Someone approving their own leave (existing rule stays, for super admins too).
- HR having to re-pick a manager for every employee by hand.

## Approaches considered

| Approach | Trade-off |
|---|---|
| A. `reports_to` per employee | Simplest, but manual per employee, breaks on every transfer, levels are only labels. |
| **B. Levels + incharge assignments by area (chosen)** | Matches the listed positions, survives transfers, small schema. Needs the resolver logic. |
| C. Configurable approval workflow engine | Most flexible (multi-step per leave type), most to build and configure; not needed yet. |

The user picked **B**, with single-step approval and HR/admin as fallback.

## Existing facts the design relies on

- `employees.id == users.id`. Employees have `branch_id`, `hr_department_id`,
  `designation_id`. (`employees.province_id` is the home address, not the work
  location; do not use it.)
- `branches.province` is a string holding the province number `"1"`..`"7"`
  (verified on current data). The work province of an employee is
  `employee.branch.province`.
- `hr_departments.department_head_id` exists but nothing uses it for approval.
- Leave flow lives in `App\Services\Hr\LeaveService` (single-step
  approve/reject/cancel) and `App\Policies\LeavePolicy`;
  `LeaveController::present()` returns `can.approve/reject/cancel` for the UI.
- HR lookups are CRUD'd through `HrSettingsController` (`hr/settings/{resource}`,
  permission `manage hr settings`); frontend `views/hr/settings/HrSettingsTab.vue`.

## Design

### Data

**`hierarchy_levels`** (setting; seeded with the six levels above)

| column | notes |
|---|---|
| id | |
| name | unique, editable ("Province Incharge") |
| rank | unique unsigned int; 1 = top (CEO). Lower rank = more authority |
| scope | `company` \| `department` \| `province` \| `branch` \| `none` |
| is_active | inactive levels are skipped by the resolver |

Seed: CEO(1, company), DCEO(2, company), Department Incharge(3, department),
Province Incharge(4, province), Branch Incharge(5, branch), Staff(6, none).
`Staff` is the default for anyone without an assignment; it cannot be assigned
(scope `none`). Scope is fixed after a level has assignments.

**`hierarchy_assignments`** (who holds a post over which area)

| column | notes |
|---|---|
| id | |
| hierarchy_level_id | FK, restrict delete |
| employee_id | FK employees, cascade |
| hr_department_id | set when level scope = department |
| province | string `"1"`..`"7"`, set when scope = province (matches `branches.province`) |
| branch_id | set when scope = branch |
| timestamps | |

Rules: exactly the scope's own area column is set, the others null (company:
all null). One incharge per level per area (unique on level + area). One
employee may hold several assignments (e.g. Branch Incharge of two branches).

**`employees.leave_approver_id`** nullable FK users — per-employee override.

### An employee's own level

An employee's rank = the smallest rank among their assignments' active levels;
no assignment = Staff's rank. Not stored; computed.

### Resolving the approver (`App\Services\Hr\LeaveApproverResolver`)

`approverFor(Employee $e): ?Employee`

1. If `leave_approver_id` is set, that employee is active, and is not `$e` → it.
2. Otherwise pick the employee's **line** (decided by the user):
   - **Head-office line**: `$e->branch->type_of_branch = 'Head Office'` →
     levels with scope `department` and `company` only
     (Department Incharge → DCEO → CEO).
   - **Branch line**: any other branch (Regional / Branch / Sub-Branch Office)
     → levels with scope `branch`, `province` and `company` only
     (Branch Incharge → Province Incharge → DCEO → CEO).
   - No branch → head-office line.

   Walk the line's active levels with `rank < rank($e)`, nearest first.
   For each level find the assignment matching `$e`'s area:
   - branch → `branch_id = $e->branch_id`
   - province → `province = $e->branch->province`
   - department → `hr_department_id = $e->hr_department_id`
   - company → any assignment of that level
3. Skip a candidate who is `$e`, inactive/soft-deleted, or on approved leave
   covering today. First remaining candidate wins.
4. None found → `null` (HR fallback only).

Resolution is **live** (computed when listing/deciding), not stored on the leave,
so a vacancy or an incharge going on leave moves the decision up automatically.
`leaves.decided_by` already records who actually decided.

`employeesAwaitingFrom(User $u)`: ids of employees whose current approver is
`$u` — used for listing. Implementation: collect the areas `$u` is incharge of,
load active employees in those areas (plus those with `leave_approver_id = $u`),
and keep those where `approverFor()` returns `$u`.

### Leave approval rules (LeavePolicy / LeaveService)

- **approve / reject**: allowed when user is the resolved approver **or** has
  `approve leaves` (HR fallback/override). Never one's own leave (unchanged).
- **cancel approved leave**: same rule as approve.
- **cancel pending**: unchanged (own, or `manage leaves` / `approve leaves`),
  plus the resolved approver.
- **view**: `view leaves`, own, or the user is the employee's resolved approver.
- `LeaveService::approve/reject` keep their checks; the policy decides who.

### API

- `hr/settings/hierarchy-levels` — added to `HrSettingsController::RESOURCES`
  (list/create/update/delete; delete blocked when it has assignments or is Staff).
- `hr/hierarchy-assignments` — index/store/update/destroy, permission
  `manage hr settings`. Validates scope/area consistency and uniqueness.
- `GET hr/employees/{id}/leave-approver` — resolved approver (name, level) so
  the leave form and employee profile can show "Your leave goes to: X".
- `GET hr/leaves?awaiting=me` — pending leaves where the user is the resolved
  approver. Non-HR approvers' default listing = own leaves + awaiting-me leaves.
- `present()` gains `approver: {id, name, level}` for pending leaves; `can.*`
  uses the updated policy.
- Employee create/update accepts `leave_approver_id`.

### UI (survey-frontend, views/hr)

- HR Settings: new **Hierarchy levels** tab (name, rank, scope, active).
- New **Incharge assignments** screen under HR Settings: table of level / area /
  employee, with add/edit; area picker changes with the level's scope
  (department list, province 1–7, branch list, nothing for company).
- Employee form: optional "Leave approver override" employee picker.
- Leave request form: shows "Will be sent to: <name> (<level>)" or
  "Will be sent to HR" when none.
- Leave requests list: "Approver" column on pending rows; an **Awaiting my
  approval** tab visible to anyone who is an incharge or has `approve leaves`.
- Sidebar/menu: leave approvals reachable for incharges without HR permissions.

### Tests

Feature tests next to `tests/Feature/HrLeaveTest.php`: resolver order per
line (head office: department → DCEO → CEO; branches: branch → province →
DCEO → CEO), skips (self, inactive, on leave,
inactive level), override, HR fallback, incharge can approve only their people,
listing `awaiting=me`, assignment validation (scope/area mismatch, duplicates).

## Calls made by Claude (correct if wrong)

- HR (`approve leaves`) can always approve any leave, not only when no incharge
  exists — keeps today's behaviour and avoids stuck leaves.
- Approver is resolved live, not stored on the leave.
- An incharge on approved leave today is skipped.
- Province scope uses the existing `branches.province` number; no new province
  table.
- `hr_departments.department_head_id` is left as is; Department Incharge comes
  from assignments. (Builder may pre-fill assignments from it in the seed
  migration.)
- One incharge per level per area.
- Within a line the walk is by rank. An employee holding several posts takes the
  highest one (e.g. Branch + Province Incharge → rank 4, so their own leave
  starts at Department Incharge). CEO leave has no one above → HR decides.
- If the employee has no branch they follow the head-office line; if their
  branch has no province, the province level is skipped (not sent straight to HR).
- Head office is detected by `branches.type_of_branch = 'Head Office'`.
- Seed migration pre-fills Department Incharge assignments from
  `hr_departments.department_head_id`. Until HR fills in the rest, leave
  falls back to HR, which is acceptable on day one.
- "Awaiting my approval" for HR users = leaves they are the resolved approver
  for, plus pending leaves with no resolved approver. The full list stays in the
  normal leave list.
- Incharges reach leave approvals without HR permissions: `hr/me` returns an
  `is_leave_approver` flag (holds any assignment or is someone's override), and
  the menu/route guard use it. The API checks the policy per leave.

## Left to the builder

- Exact Vue component split and route names.
- How `employeesAwaitingFrom` is made efficient (eager loading, caching per request).
- Province labels (number → name) source for the area picker.

## Known data issue (not fixed here)

- Some branches' `province` and `under_regional_office` disagree (e.g. a
  Sub-Branch Office with province `2` under "Koshi Regional Office"). Province
  Incharge resolution will follow `branches.province`; HR should clean the data.
