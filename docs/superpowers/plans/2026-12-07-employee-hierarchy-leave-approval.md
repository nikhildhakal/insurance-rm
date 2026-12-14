# Employee Hierarchy & Hierarchy-Based Leave Approval Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.
>
> **Project rules:** Never commit — the user commits. At the end of each task, stop, report, and get the user's go-ahead before starting the next task. Problems found in existing code go in the TODO at the end of this plan, not fixed mid-task. Do not mention "PeoplePro" in code comments.

**Goal:** Let HR define hierarchy levels and incharge posts over areas, and route each leave request to the nearest available incharge above the employee (HR can always step in).

**Architecture:** Two new tables (`hierarchy_levels`, `hierarchy_assignments`) plus `employees.leave_approver_id`. A `LeaveApproverResolver` service computes the approver live from the employee's branch (head-office line vs branch line), province and department. `LeavePolicy` and `LeaveController` use the resolver; the Vue HR settings and leave screens get new tabs/columns.

**Tech Stack:** Laravel (PHPUnit feature tests on in-memory SQLite via `HrTestCase`), Spatie permissions, Vue 3 + vue-router.

**Spec:** `docs/superpowers/specs/2026-12-07-employee-hierarchy-leave-approval-design.md`

## Global Constraints

- Levels seeded: CEO(1, company), DCEO(2, company), Department Incharge(3, department), Province Incharge(4, province), Branch Incharge(5, branch), Staff(6, none). Rank 1 = top.
- Scopes: `company` | `department` | `province` | `branch` | `none`. `none` cannot be assigned.
- Head-office line (`branches.type_of_branch = 'Head Office'`, or no branch): department → company levels. Branch line (any other branch): branch → province → company levels.
- Province = `branches.province` string `"1"`..`"7"`; labels from `EmployeeController::PROVINCES`.
- One incharge per level per area. Employee rank = smallest rank of their active assigned levels, else Staff rank.
- Skip candidates who are the employee, inactive / soft-deleted, or on approved leave covering today.
- `approve leaves` holders can always approve/reject any leave. Nobody decides their own leave.
- Approver is resolved live; nothing new is stored on `leaves`.
- New admin endpoints use permission `manage hr settings`.

## Review Focus

- Incharge who is also the employee's `leave_approver_id` override but inactive → override skipped, chain used (test in Task 2).
- Employee whose branch has `province = null` on the branch line → province level skipped, goes to DCEO (Task 2).
- Incharge tries to approve a leave of someone in their branch whose resolved approver is a *closer* override person → 403 (Task 4).
- Non-HR incharge listing `/api/hr/leaves` without `awaiting` must not see other employees' approved/rejected history outside their reports (Task 4).
- Deleting a hierarchy level that still has assignments, or the Staff level → 422 (Task 3).

---

## File Structure

**API (`survey-api/`)**
- Create `database/migrations/2026_12_24_000001_create_employee_hierarchy_tables.php` — levels, assignments, `employees.leave_approver_id`, seed levels, prefill Department Incharge from `hr_departments.department_head_id`.
- Create `app/Models/HierarchyLevel.php`, `app/Models/HierarchyAssignment.php`.
- Modify `app/Models/Employee.php` — `hierarchyAssignments()`, `leaveApprover()`, fillable `leave_approver_id`.
- Create `app/Services/Hr/ResolvedApprover.php`, `app/Services/Hr/LeaveApproverResolver.php`.
- Modify `app/Http/Controllers/Api/Hr/HrSettingsController.php` — resource `hierarchy-levels`.
- Create `app/Http/Controllers/Api/Hr/HierarchyAssignmentController.php`.
- Modify `app/Policies/LeavePolicy.php`, `app/Http/Controllers/Api/Hr/LeaveController.php`, `app/Http/Controllers/Api/Hr/EmployeeController.php`, `app/Http/Controllers/AuthController.php`, `routes/api.php`.
- Modify `tests/Feature/HrTestCase.php` — add migration, `province`/`type_of_branch` columns on test `branches`.
- Create `tests/Feature/HrHierarchyResolverTest.php`, `tests/Feature/HrHierarchySettingsTest.php`, `tests/Feature/HrHierarchyLeaveApprovalTest.php`.

**Frontend (`survey-frontend/src/`)**
- Modify `views/hr/HrSettings.vue` — "Hierarchy Levels" tab.
- Create `views/hr/settings/HierarchyAssignments.vue` — incharge assignments tab.
- Modify `views/hr/HrLeaves.vue`, `views/hr/leaves/LeaveRequests.vue`, `views/hr/leaves/LeaveRequestForm.vue`, `views/hr/EmployeeForm.vue`, `components/layout/Sidebar.vue`, `router/index.js`.

---

### Task 1: Schema, models and seed

**Files:**
- Create: `survey-api/database/migrations/2026_12_24_000001_create_employee_hierarchy_tables.php`
- Create: `survey-api/app/Models/HierarchyLevel.php`, `survey-api/app/Models/HierarchyAssignment.php`
- Modify: `survey-api/app/Models/Employee.php`
- Modify: `survey-api/tests/Feature/HrTestCase.php` (append migration to `HR_MIGRATIONS`; add `$table->string('type_of_branch')->nullable(); $table->string('province')->nullable();` to the test `branches` table)
- Test: `survey-api/tests/Feature/HrHierarchySettingsTest.php`

**Interfaces:**
- Produces:
  - `HierarchyLevel` — fillable `name, rank, scope, is_active`; consts `SCOPE_COMPANY='company'`, `SCOPE_DEPARTMENT='department'`, `SCOPE_PROVINCE='province'`, `SCOPE_BRANCH='branch'`, `SCOPE_NONE='none'`, `SCOPES` (all five); `assignments(): HasMany`; `scopeActive(Builder)`.
  - `HierarchyAssignment` — fillable `hierarchy_level_id, employee_id, hr_department_id, province, branch_id`; `level(): BelongsTo`, `employee(): BelongsTo`, `department(): BelongsTo(HrDepartment)`, `branch(): BelongsTo`.
  - `Employee::hierarchyAssignments(): HasMany`, `Employee::leaveApprover(): BelongsTo(Employee::class, 'leave_approver_id')`.
- Schema: `hierarchy_levels(id, name unique 100, rank unsignedSmallInteger unique, scope string 20, is_active bool default true, timestamps)`; `hierarchy_assignments(id, hierarchy_level_id FK restrict, employee_id FK employees cascade, hr_department_id FK nullable cascade, province string 2 nullable, branch_id FK branches nullable cascade, timestamps, unique(hierarchy_level_id, hr_department_id, province, branch_id) as 'hierarchy_assignments_area_unique')`; `employees.leave_approver_id` nullable FK users nullOnDelete.
  - Note: SQL unique treats NULLs as distinct, so company-level uniqueness is enforced in the controller (Task 3), not the index.

- [ ] **Step 1: Write the failing test** `test_migration_seeds_levels_and_prefills_department_incharges`

```php
// setUp: parent::setUp(); create HrDepartment 'Finance' with department_head_id = $head->id BEFORE running
// the hierarchy migration (run HR_MIGRATIONS minus the last file, insert, then run the last file).
$this->assertSame(
    [['CEO',1,'company'],['DCEO',2,'company'],['Department Incharge',3,'department'],
     ['Province Incharge',4,'province'],['Branch Incharge',5,'branch'],['Staff',6,'none']],
    HierarchyLevel::orderBy('rank')->get()->map(fn ($l) => [$l->name, $l->rank, $l->scope])->all()
);
$a = HierarchyAssignment::sole();
$this->assertSame('Department Incharge', $a->level->name);
$this->assertSame($head->id, $a->employee_id);
$this->assertSame($finance->id, $a->hr_department_id);
$this->assertTrue(Schema::hasColumn('employees', 'leave_approver_id'));
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test --filter=HrHierarchySettingsTest`
Expected: FAIL (migration file / class not found)

- [ ] **Step 3: Implement migration and models** as specified in Interfaces. Prefill inserts one Department Incharge row per `hr_departments` row with non-null `department_head_id` that exists in `employees`. `down()` drops the column (with FK) and both tables.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=HrHierarchySettingsTest`
Expected: PASS. Also run `php artisan test --filter=Hr` — all existing HR tests still PASS.

- [ ] **Step 5: Stop — report to user, user commits, confirm before Task 2.**

---

### Task 2: LeaveApproverResolver

**Files:**
- Create: `survey-api/app/Services/Hr/ResolvedApprover.php`, `survey-api/app/Services/Hr/LeaveApproverResolver.php`
- Test: `survey-api/tests/Feature/HrHierarchyResolverTest.php`

**Interfaces:**
- Consumes: Task 1 models.
- Produces:
  - `final readonly class ResolvedApprover { public function __construct(public Employee $employee, public string $via) {} }` — `$via` is the level name, or `'Approver override'`.
  - `LeaveApproverResolver::approverFor(Employee $employee, ?CarbonImmutable $today = null): ?ResolvedApprover`
  - `LeaveApproverResolver::rankOf(Employee $employee): int`
  - `LeaveApproverResolver::isApproverFor(User $user, Employee $employee): bool`
  - `LeaveApproverResolver::employeeIdsAwaiting(User $user): array` — `int[]` of employees whose resolved approver is `$user`.
  - `LeaveApproverResolver::isLeaveApprover(User $user): bool` — user holds any assignment or is anyone's `leave_approver_id`.
- Register as a scoped singleton (`$this->app->scoped(LeaveApproverResolver::class)` in `AppServiceProvider`) and memoise active levels per instance.

Algorithm for `approverFor`:
```
1. if leave_approver_id set → candidate = that employee; if usable(candidate) return (candidate, 'Approver override')
2. branch = employee.branch; headOffice = branch === null || branch.type_of_branch === 'Head Office'
   scopes = headOffice ? [department, company] : [branch, province, company]
3. for level in active levels where scope in scopes and rank < rankOf(employee), ordered rank DESC:
       area match: branch → branch_id = employee.branch_id
                   province → province = branch.province (skip level if null)
                   department → hr_department_id = employee.hr_department_id (skip level if null)
                   company → any
       for assignment in matches (ordered by id): if usable(assignment.employee) return (it, level.name)
4. return null
usable(c) = c exists, not soft-deleted, c.is_active, c.id != employee.id, no approved Leave of c overlapping today
```

- [ ] **Step 1: Write the failing tests.** Fixture in `setUp`: branches `HO` (type `Head Office`, province `3`), `KTM` (type `Branch Office`, province `3`), `BRT` (type `Branch Office`, province `1`), `NOPROV` (type `Branch Office`, province null); department `Finance`; employees `ceo(HO), dceo(HO), finHead(HO, Finance), p3Head(KTM), ktmHead(KTM), hoStaff(HO, Finance), ktmStaff(KTM, Finance), brtStaff(BRT), noProvStaff(NOPROV)`; assignments CEO→ceo, DCEO→dceo, Department Incharge(Finance)→finHead, Province Incharge('3')→p3Head, Branch Incharge(KTM)→ktmHead. Helper `via(Employee $e): ?array` returns `[name, via]`.

```php
public function test_branch_line_walks_branch_then_province_then_company(): void
{
    $this->assertSame(['ktmHead', 'Branch Incharge'], $this->via($this->ktmStaff));
    $this->assertSame(['p3Head', 'Province Incharge'], $this->via($this->ktmHead));
    $this->assertSame(['dceo', 'DCEO'], $this->via($this->p3Head));
    $this->assertSame(['dceo', 'DCEO'], $this->via($this->brtStaff)); // no BRT or province-1 incharge
}
public function test_head_office_line_walks_department_then_company(): void
{
    $this->assertSame(['finHead', 'Department Incharge'], $this->via($this->hoStaff));
    $this->assertSame(['dceo', 'DCEO'], $this->via($this->finHead));
    $this->assertSame(['ceo', 'CEO'], $this->via($this->dceo));
    $this->assertNull($this->resolver->approverFor($this->ceo));
}
public function test_branch_line_ignores_department_incharge(): void
{   // ktmStaff is in Finance, but branch line never uses department scope
    HierarchyAssignment::where('branch_id', $this->ktm->id)->delete();
    HierarchyAssignment::where('province', '3')->delete();
    $this->assertSame(['dceo', 'DCEO'], $this->via($this->ktmStaff));
}
public function test_missing_province_skips_province_level(): void
{
    $this->assertSame(['dceo', 'DCEO'], $this->via($this->noProvStaff));
}
public function test_skips_inactive_on_leave_and_inactive_levels(): void
{
    $this->ktmHead->update(['is_active' => false]);
    $this->assertSame(['p3Head', 'Province Incharge'], $this->via($this->ktmStaff));
    Leave::create([...approved leave for p3Head covering today...]);
    $this->assertSame(['dceo', 'DCEO'], $this->via($this->ktmStaff));
    HierarchyLevel::where('name', 'DCEO')->update(['is_active' => false]);
    $this->assertSame(['ceo', 'CEO'], $this->via($this->ktmStaff));
}
public function test_highest_post_sets_rank(): void
{   // ktmHead also becomes Province Incharge of province 1 → rank 4; only levels with rank < 4
    // are walked, and the branch line has only company levels above 4 → DCEO.
    HierarchyAssignment::create(['hierarchy_level_id' => $this->level('Province Incharge'), 'employee_id' => $this->ktmHead->id, 'province' => '1']);
    $this->assertSame(4, $this->resolver->rankOf($this->ktmHead));
    $this->assertSame(['dceo', 'DCEO'], $this->via($this->ktmHead));
}
public function test_override_wins_unless_unusable(): void
{
    $this->ktmStaff->update(['leave_approver_id' => $this->finHead->id]);
    $this->assertSame(['finHead', 'Approver override'], $this->via($this->ktmStaff));
    $this->finHead->update(['is_active' => false]);
    $this->assertSame(['ktmHead', 'Branch Incharge'], $this->via($this->ktmStaff));
}
public function test_awaiting_and_is_leave_approver(): void
{
    $this->assertEqualsCanonicalizing([$this->ktmStaff->id], $this->resolver->employeeIdsAwaiting(User::find($this->ktmHead->id)));
    $this->assertEqualsCanonicalizing(
        [$this->brtStaff->id, $this->noProvStaff->id, $this->p3Head->id, $this->finHead->id],
        $this->resolver->employeeIdsAwaiting(User::find($this->dceo->id)));
    $this->assertTrue($this->resolver->isLeaveApprover(User::find($this->ktmHead->id)));
    $this->assertFalse($this->resolver->isLeaveApprover(User::find($this->ktmStaff->id)));
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter=HrHierarchyResolverTest`
Expected: FAIL (class `LeaveApproverResolver` not found)

- [ ] **Step 3: Implement `ResolvedApprover` and `LeaveApproverResolver`** per Interfaces and the algorithm. `employeeIdsAwaiting`: candidate set = active employees in areas of `$user`'s assignments (company-scope assignment → all active employees) ∪ employees with `leave_approver_id = $user->id`; eager-load `branch`; keep those where `approverFor($e)?->employee->id === $user->id`.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test --filter=HrHierarchyResolverTest`
Expected: PASS

- [ ] **Step 5: Stop — report to user, user commits, confirm before Task 3.**

---

### Task 3: Hierarchy settings API

**Files:**
- Modify: `survey-api/app/Http/Controllers/Api/Hr/HrSettingsController.php`
- Create: `survey-api/app/Http/Controllers/Api/Hr/HierarchyAssignmentController.php`
- Modify: `survey-api/routes/api.php` (new group next to `hr/settings/{resource}`)
- Test: `survey-api/tests/Feature/HrHierarchySettingsTest.php`

**Interfaces:**
- Consumes: Task 1 models; `EmployeeController::PROVINCES`.
- Produces (all `permission:manage hr settings`):
  - `hr/settings/hierarchy-levels` — CRUD via `HrSettingsController`; list ordered by `rank`, `withCount('assignments')`. Rules: `name` required unique max 100; `rank` required int 1..999 unique; `scope` `Rule::in(HierarchyLevel::SCOPES)`; `is_active` boolean. Update refuses scope change when `assignments_count > 0` (422 "Scope cannot change while the level has incharges."). Delete: `USED_BY['hierarchy-levels'] = ['assignments', 'incharge assignment(s)']`; deleting scope `none` level → 422 "The Staff level cannot be deleted."
  - `GET/POST hr/hierarchy-assignments`, `PUT/DELETE hr/hierarchy-assignments/{assignment}` — `HierarchyAssignmentController@index|store|update|destroy`. Body: `hierarchy_level_id, employee_id, hr_department_id?, province?, branch_id?`. Validation: level scope `none` → 422; exactly the scope's area field present and others null (company: none); `province` in `array_map('strval', array_keys(PROVINCES))`; duplicate (level + area) → 422 "This post already has an incharge: <name>." Index response row: `{id, level: {id,name,rank,scope}, employee: {id, full_name, staff_id}, area_label, hr_department_id, province, branch_id}` where `area_label` is "Whole company" / department name / "Province: Bagmati" / branch name; ordered by level rank then area_label.

- [ ] **Step 1: Write the failing tests**

```php
public function test_hr_manages_levels_and_cannot_delete_used_or_staff_level(): void
// asHrAdmin; POST hr/settings/hierarchy-levels {name:'Regional Incharge', rank:7, scope:'province'} → 201
// DELETE level 'Department Incharge' (has prefilled assignment) → 422
// DELETE 'Staff' → 422, message 'The Staff level cannot be deleted.'
// PUT 'Department Incharge' scope 'branch' → 422
public function test_assignment_validation(): void
// POST Branch Incharge with province '3' and no branch_id → 422 errors on branch_id
// POST Staff level → 422
// POST CEO with branch_id → 422
// POST Province Incharge province '9' → 422
// POST Branch Incharge branch KTM for A → 201, area_label 'KTM'; again for B → 422 message contains A's name
// POST CEO for A → 201; POST CEO for B → 422
public function test_employee_without_permission_gets_403(): void
// asEmployee → GET hr/hierarchy-assignments 403, GET hr/settings/hierarchy-levels 403
```

- [ ] **Step 2: Run to verify failures** — `php artisan test --filter=HrHierarchySettingsTest` → new tests FAIL (404 routes).

- [ ] **Step 3: Implement** the settings resource and `HierarchyAssignmentController` per Interfaces.

- [ ] **Step 4: Run to verify pass** — `php artisan test --filter=HrHierarchySettingsTest` → PASS.

- [ ] **Step 5: Stop — report to user, user commits, confirm before Task 4.**

---

### Task 4: Leave approval uses the hierarchy

**Files:**
- Modify: `survey-api/app/Policies/LeavePolicy.php`
- Modify: `survey-api/app/Http/Controllers/Api/Hr/LeaveController.php` (`index`, `present`, new `approver`)
- Modify: `survey-api/app/Http/Controllers/Api/Hr/EmployeeController.php` (`leave_approver_id` rule + show payload)
- Modify: `survey-api/app/Http/Controllers/AuthController.php` (user payload)
- Modify: `survey-api/routes/api.php`
- Test: `survey-api/tests/Feature/HrHierarchyLeaveApprovalTest.php`; run existing `HrLeaveTest` unchanged.

**Interfaces:**
- Consumes: `LeaveApproverResolver` (Task 2).
- Produces:
  - `LeavePolicy::approve` = not own AND (`can('approve leaves')` OR `resolver->isApproverFor($user, $leave->employee)`). `reject` = approve. `view` adds `isApproverFor`. `cancel`: approved → approve rule; pending → existing rule OR `isApproverFor`. Resolve the resolver via `app(LeaveApproverResolver::class)` (policy constructor injection also fine).
  - `LeaveController::index`: new filter `awaiting` (`'me'`). `awaiting=me` → `status=pending` and `employee_id IN employeeIdsAwaiting(user)`; for `approve leaves` users also include pending leaves whose employee has no resolved approver. Users without `view leaves`: default list = own leaves ∪ leaves of `employeeIdsAwaiting(user)` (any status).
  - `present()` adds `'approver' => pending ? ['id','name','via'] | null : null` (name = `full_name`).
  - `GET hr/employees/{employee}/leave-approver` (middleware `ViewEmployeeOrSelf`) → `{approver: {id, name, via} | null}`.
  - Employee store/update accepts `leave_approver_id` (`nullable|integer|exists:employees,id`; on update the controller returns 422 when it equals the employee's own id); employee show returns `leave_approver_id` and `leave_approver_name`.
  - `AuthController` user payload adds `'is_leave_approver' => app(LeaveApproverResolver::class)->isLeaveApprover($user)`.

- [ ] **Step 1: Write the failing tests** (fixture: same branches/assignments as Task 2, minimal; employee role for staff and incharges; `hr_admin` user; fiscal year + all-week shift + annual leave type as in `HrLeaveTest`).

```php
public function test_branch_incharge_approves_own_staff_only(): void
// ktmStaff requests leave → as ktmHead: GET leaves/{id} can.approve true, POST approve 200 status approved, decided_by ktmHead
// brtStaff requests leave → as ktmHead: POST approve 403, GET show 403
public function test_awaiting_me_lists_pending_for_resolved_approver(): void
// ktmStaff + brtStaff pending → as ktmHead GET leaves?awaiting=me → only ktmStaff's; row approver.name 'ktm Head', approver.via 'Branch Incharge'
// as hr_admin GET leaves?awaiting=me → includes ceo's pending leave (no approver) and not ktmStaff's
public function test_hr_can_still_approve_anyone(): void
// hr_admin approves ktmStaff leave → 200
public function test_incharge_list_is_scoped(): void
// ktmStaff approved leave + brtStaff approved leave → as ktmHead GET leaves → contains ktmStaff's and ktmHead's own, not brtStaff's
public function test_override_takes_approval_away_from_incharge(): void
// ktmStaff.leave_approver_id = finHead → as ktmHead approve → 403; as finHead → 200
public function test_leave_approver_endpoint_and_user_flag(): void
// as ktmStaff GET hr/employees/{ktmStaff}/leave-approver → approver.via 'Branch Incharge'
// GET /api/user (AuthController@user) as ktmHead → is_leave_approver true; as ktmStaff → false
public function test_nobody_approves_own_leave_even_as_resolved_override(): void
// ktmHead.leave_approver_id = ktmHead rejected at validation (422); ktmHead own leave → as ktmHead approve 403
```

- [ ] **Step 2: Run to verify failures** — `php artisan test --filter=HrHierarchyLeaveApprovalTest` → FAIL.

- [ ] **Step 3: Implement** policy, controller, employee and auth changes per Interfaces. Remove the duplicate own-check in `present()` `can.*` only if the policy now covers it (it does: keep behaviour identical).

- [ ] **Step 4: Run to verify pass** — `php artisan test --filter=Hr` → all PASS (including untouched `HrLeaveTest`).

- [ ] **Step 5: Stop — report to user, user commits, confirm before Task 5.**

---

### Task 5: Frontend — hierarchy settings

**Files:**
- Modify: `survey-frontend/src/views/hr/HrSettings.vue`
- Create: `survey-frontend/src/views/hr/settings/HierarchyAssignments.vue`

**Interfaces:**
- Consumes: Task 3 endpoints; `lookups` from `hr/lookups` (`departments`, `branches` already there). Add `'provinces' => collect(EmployeeController::PROVINCES)->map(fn ($n, $id) => ['id' => (string) $id, 'name' => $n])->values()` to `HrDashboardController::lookups`; employee picker uses `GET hr/employees/options`.
- Produces:
  - "Hierarchy Levels" tab using the existing `HrSettingsTab` config pattern (`resource: 'hierarchy-levels'`; columns Name, Rank, Scope, Incharges (`assignments_count`), Status; form fields name, rank, scope select with labels Company/Department/Province/Branch/None, is_active).
  - "Incharges" tab rendering `HierarchyAssignments.vue`: `AppTable` of Level / Area (`area_label`) / Employee; add/edit modal with Level select, then area picker driven by the level's scope (department `AppSelect`, province `AppSelect` 1–7 with names, branch `AppSelect`, nothing for company), Employee select; delete with confirm. Errors from 422 shown via toast like other HR settings.

- [ ] **Step 1:** Implement both tabs.
- [ ] **Step 2:** Run `npm run lint` and `npm run build` in `survey-frontend` → no errors.
- [ ] **Step 3:** Manual check in the browser (dev server): create a Branch Incharge for a branch, try a duplicate (error toast), delete it.
- [ ] **Step 4: Stop — report to user, user commits, confirm before Task 6.**

---

### Task 6: Frontend — leave approval screens

**Files:**
- Modify: `survey-frontend/src/views/hr/HrLeaves.vue`, `views/hr/leaves/LeaveRequests.vue`, `views/hr/leaves/LeaveRequestForm.vue`, `views/hr/EmployeeForm.vue`, `components/layout/Sidebar.vue`, `router/index.js`

**Interfaces:**
- Consumes: Task 4 API (`awaiting=me`, `approver` on rows, `leave-approver` endpoint, `is_leave_approver` on the auth user, `leave_approver_id` on employee).
- Produces:
  - `HrLeaves.vue`: new first tab `{ id: 'awaiting', label: 'Awaiting My Approval' }` rendering `LeaveRequests` with prop `awaiting: true` (adds `awaiting=me` to the query, hides the status filter). Shown when `can('approve leaves') || auth.user.is_leave_approver`. Balances tab only with `view leaves`.
  - `LeaveRequests.vue`: "Approver" column — pending rows show `approver.name` + `approver.via` small text, or "HR" when null; other rows "—".
  - Router: `/hr/leaves` meta permission becomes `[]` plus a guard check `meta.leaveApprover: true` → allowed when `hasPermission(user, ['view leaves','approve leaves']) || user.is_leave_approver`, else `/403`.
  - Sidebar: Leaves item shown when `can('view leaves', 'approve leaves') || auth.user?.is_leave_approver`.
  - `LeaveRequestForm.vue`: after employee is known, `GET hr/employees/{id}/leave-approver`; show "Will be sent to: <name> (<via>)" or "Will be sent to HR".
  - `EmployeeForm.vue`: optional "Leave approver override" employee `AppSelect` (`leave_approver_id`), excluding the employee being edited.

- [ ] **Step 1:** Implement.
- [ ] **Step 2:** `npm run lint` and `npm run build` → no errors.
- [ ] **Step 3:** Manual check: log in as a Branch Incharge without HR permissions → sidebar shows Leaves, only "Awaiting My Approval" + own requests, approve works; as staff → form shows "Will be sent to …".
- [ ] **Step 4: Stop — report to user, user commits.**

---

### Task 7: Final verification

- [ ] Run `php artisan test --filter=Hr` → all PASS.
- [ ] Run `php artisan migrate --pretend` against the dev DB → only the new migration listed, SQL looks right.
- [ ] `npm run build` in `survey-frontend` → success.
- [ ] Report results and the TODO list below to the user.

---

## TODO — existing issues found (not fixed in this work)

- Branch master data: some branches' `province` disagrees with `under_regional_office` (e.g. a Sub-Branch Office with province `2` under "Koshi Regional Office"). Province Incharge follows `branches.province`; HR should clean the data.
- `branches.province` and `under_regional_office` are free-text strings rather than foreign keys.
- `hr_departments.department_head_id` is now duplicated by Department Incharge assignments; consider deriving one from the other later.
- Two tests fail in this environment regardless of this work: `DynamicSummaryReportTest::test_dynamic_report_requires_authentication` (connects to MySQL as root without a password) and `NotificationPushTest::test_users_may_only_listen_to_their_own_channel` (`Pusher\Pusher` class missing for the reverb broadcaster).
- `GET /api/subs-check` returns 500 on the local dev setup (seen in the browser console on every page load).
- `survey-frontend/src/components/layout/Sidebar.vue` imports `PlusCircle` but never uses it (ESLint `no-unused-vars` error).

### Deferred minors from the final review
- An inactive employee's pending leave appears in nobody's "Awaiting My Approval" queue (HR still sees it in the full list).
- An approver by override only, without `request leave` / `view leaves`, gets a "Failed to load leave types" toast on /hr/leaves (`LeaveTypeController::index`).
- `is_leave_approver` refreshes only with the auth payload: someone given a post mid-session needs a reload to see the Leaves menu.
- The migration's department-head prefill does not exclude soft-deleted employees (rows show "—" in Incharges; resolver skips them).
- A non-HR incharge sees the full leave history of anyone they currently approve for, including people they only cover temporarily.
- Company-level post uniqueness (CEO/DCEO) is checked only in the controller; two simultaneous requests could create two posts.
