<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\HierarchyAssignment;
use App\Models\HierarchyLevel;
use App\Models\HrDepartment;
use App\Models\Leave;
use App\Models\LeaveType;
use App\Models\OfficeShift;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

/**
 * Leave is decided by the employee's resolved hierarchy approver, or by HR (approve leaves).
 */
class HrHierarchyLeaveApprovalTest extends HrTestCase
{
    /** @var array<string, Employee> */
    private array $e = [];

    private User $hr;

    private LeaveType $annual;

    protected function setUp(): void
    {
        parent::setUp();
        $this->runHrMigrations();

        DB::table('fiscal_years')->insert(['fiscal_year' => '2083-084', 'start_date' => '2026-07-17', 'end_date' => '2027-07-16']);
        $this->annual = LeaveType::create(['name' => 'Annual Leave', 'allocated_days' => 20]);
        $allWeek = OfficeShift::create(collect(OfficeShift::DAYS)
            ->mapWithKeys(fn ($d) => ["{$d}_in" => '09:00', "{$d}_out" => '17:00'])
            ->all() + ['shift_name' => 'All Week'])->id;

        $branch = fn (string $name, string $type, string $province) => DB::table('branches')->insertGetId([
            'branch_name_english' => $name, 'type_of_branch' => $type, 'province' => $province,
        ]);
        $ho = $branch('HO', 'Head Office', '3');
        $ktm = $branch('KTM', 'Branch Office', '3');
        $brt = $branch('BRT', 'Branch Office', '1');
        $finance = HrDepartment::create(['name' => 'Finance'])->id;

        foreach ([
            'ceo' => [$ho, null], 'finHead' => [$ho, $finance], 'ktmHead' => [$ktm, null],
            'ktmStaff' => [$ktm, $finance], 'brtStaff' => [$brt, null],
        ] as $key => [$branchId, $departmentId]) {
            $this->e[$key] = $this->makeEmployee($key, 'X', [
                'branch_id' => $branchId, 'hr_department_id' => $departmentId, 'office_shift_id' => $allWeek,
            ]);
            User::find($this->e[$key]->id)->assignRole(Role::findByName('employee', 'sanctum'));
        }

        $level = fn (string $name) => HierarchyLevel::where('name', $name)->value('id');
        HierarchyAssignment::create(['hierarchy_level_id' => $level('CEO'), 'employee_id' => $this->e['ceo']->id]);
        HierarchyAssignment::create(['hierarchy_level_id' => $level('Department Incharge'), 'employee_id' => $this->e['finHead']->id, 'hr_department_id' => $finance]);
        HierarchyAssignment::create(['hierarchy_level_id' => $level('Branch Incharge'), 'employee_id' => $this->e['ktmHead']->id, 'branch_id' => $ktm]);

        $this->hr = User::query()->forceCreate(['name' => 'HR Officer', 'email' => 'hr.officer@example.test', 'password' => 'x']);
        $this->hr->assignRole(Role::findByName('hr_admin', 'sanctum'));
    }

    private function as(string $who): void
    {
        Sanctum::actingAs($who === 'hr' ? $this->hr : User::find($this->e[$who]->id), ['*'], 'sanctum');
        app()->forgetScopedInstances();
    }

    /** A pending leave requested by the employee themselves. */
    private function pendingLeave(string $who, string $date = '2027-01-05'): int
    {
        $this->as($who);

        return $this->postJson('/api/hr/leaves', [
            'leave_type_id' => $this->annual->id, 'start_date' => $date, 'end_date' => $date,
        ])->assertCreated()->json('id');
    }

    private function approvedLeave(string $who): int
    {
        return Leave::create([
            'employee_id' => $this->e[$who]->id, 'leave_type_id' => $this->annual->id,
            'start_date' => '2027-02-01', 'end_date' => '2027-02-01', 'total_days' => 1, 'status' => Leave::STATUS_APPROVED,
        ])->id;
    }

    public function test_branch_incharge_approves_own_staff_only(): void
    {
        $mine = $this->pendingLeave('ktmStaff');
        $other = $this->pendingLeave('brtStaff');

        $this->as('ktmHead');
        $this->getJson("/api/hr/leaves/{$mine}")
            ->assertOk()
            ->assertJsonPath('can.approve', true)
            ->assertJsonPath('approver.name', 'ktmHead X')
            ->assertJsonPath('approver.via', 'Branch Incharge');
        $this->postJson("/api/hr/leaves/{$mine}/approve")
            ->assertOk()
            ->assertJsonPath('status', 'approved')
            ->assertJsonPath('decided_by', 'ktmHead X');

        $this->getJson("/api/hr/leaves/{$other}")->assertForbidden();
        $this->postJson("/api/hr/leaves/{$other}/approve")->assertForbidden();
        $this->postJson("/api/hr/leaves/{$other}/reject", ['remarks' => 'No'])->assertForbidden();
    }

    public function test_incharge_can_reject_and_cancel_for_their_staff(): void
    {
        $first = $this->pendingLeave('ktmStaff', '2027-01-05');
        $second = $this->pendingLeave('ktmStaff', '2027-01-06');

        $this->as('ktmHead');
        $this->postJson("/api/hr/leaves/{$first}/reject", ['remarks' => 'Busy week'])->assertOk()->assertJsonPath('status', 'rejected');
        $this->postJson("/api/hr/leaves/{$second}/approve")->assertOk();
        $this->postJson("/api/hr/leaves/{$second}/cancel")->assertOk()->assertJsonPath('status', 'cancelled');
    }

    public function test_awaiting_me_lists_pending_for_resolved_approver(): void
    {
        $mine = $this->pendingLeave('ktmStaff');
        $this->pendingLeave('brtStaff');
        $ceoLeave = $this->pendingLeave('ceo');
        $this->approvedLeave('ktmStaff');

        $this->as('ktmHead');
        $rows = $this->getJson('/api/hr/leaves?awaiting=me')->assertOk()->json('data');
        $this->assertSame([$mine], array_column($rows, 'id'));

        // HR: leaves with no resolved approver (the CEO's), not ones an incharge decides.
        $this->as('hr');
        $ids = array_column($this->getJson('/api/hr/leaves?awaiting=me')->assertOk()->json('data'), 'id');
        $this->assertContains($ceoLeave, $ids);
        $this->assertNotContains($mine, $ids);
        $this->getJson("/api/hr/leaves/{$ceoLeave}")->assertJsonPath('approver', null);
    }

    public function test_hr_can_still_approve_anyone(): void
    {
        $leave = $this->pendingLeave('ktmStaff');

        $this->as('hr');
        $this->postJson("/api/hr/leaves/{$leave}/approve")->assertOk()->assertJsonPath('status', 'approved');
    }

    public function test_incharge_list_is_scoped(): void
    {
        $staff = $this->approvedLeave('ktmStaff');
        $outside = $this->approvedLeave('brtStaff');
        $own = $this->pendingLeave('ktmHead');

        $this->as('ktmHead');
        $ids = array_column($this->getJson('/api/hr/leaves')->assertOk()->json('data'), 'id');
        $this->assertEqualsCanonicalizing([$staff, $own], $ids);
        $this->assertNotContains($outside, $ids);

        // Plain staff still see only their own.
        $this->as('ktmStaff');
        $this->assertSame([$staff], array_column($this->getJson('/api/hr/leaves')->json('data'), 'id'));
    }

    public function test_override_takes_approval_away_from_incharge(): void
    {
        $this->e['ktmStaff']->update(['leave_approver_id' => $this->e['finHead']->id]);
        $leave = $this->pendingLeave('ktmStaff');

        $this->as('ktmHead');
        $this->postJson("/api/hr/leaves/{$leave}/approve")->assertForbidden();

        $this->as('finHead');
        $this->getJson("/api/hr/leaves/{$leave}")->assertJsonPath('approver.via', 'Approver override');
        $this->postJson("/api/hr/leaves/{$leave}/approve")->assertOk();
    }

    public function test_leave_approver_endpoint_and_user_flag(): void
    {
        $this->as('ktmStaff');
        $this->getJson("/api/hr/employees/{$this->e['ktmStaff']->id}/leave-approver")
            ->assertOk()
            ->assertJsonPath('approver.name', 'ktmHead X')
            ->assertJsonPath('approver.via', 'Branch Incharge');
        $this->getJson("/api/hr/employees/{$this->e['brtStaff']->id}/leave-approver")->assertForbidden();
        $this->getJson('/api/user')->assertOk()->assertJsonPath('is_leave_approver', false);

        $this->as('ceo');
        $this->getJson("/api/hr/employees/{$this->e['ceo']->id}/leave-approver")->assertOk()->assertJsonPath('approver', null);

        $this->as('ktmHead');
        $this->getJson('/api/user')->assertOk()->assertJsonPath('is_leave_approver', true);
    }

    public function test_employee_approver_override_is_saved_and_cannot_be_self(): void
    {
        $this->as('hr');
        $id = $this->e['ktmStaff']->id;

        $this->putJson("/api/hr/employees/{$id}", ['first_name' => 'ktmStaff', 'leave_approver_id' => $id])
            ->assertUnprocessable()->assertJsonValidationErrors('leave_approver_id');
        $this->putJson("/api/hr/employees/{$id}", ['first_name' => 'ktmStaff', 'leave_approver_id' => $this->e['finHead']->id])
            ->assertOk()
            ->assertJsonPath('leave_approver_id', $this->e['finHead']->id)
            ->assertJsonPath('leave_approver_name', 'finHead X');
    }

    public function test_nobody_approves_own_leave(): void
    {
        $this->e['ktmHead']->update(['leave_approver_id' => $this->e['finHead']->id]);
        $leave = $this->pendingLeave('ktmHead');

        $this->as('ktmHead');
        $this->postJson("/api/hr/leaves/{$leave}/approve")->assertForbidden();
    }

    public function test_leave_list_query_count_does_not_grow_per_row(): void
    {
        // Ten staff, each with an approver override and a pending leave.
        foreach (range(1, 10) as $i) {
            $staff = $this->makeEmployee("Staff{$i}", 'Y', ['branch_id' => $this->e['ktmStaff']->branch_id, 'office_shift_id' => $this->e['ktmStaff']->office_shift_id]);
            $staff->update(['leave_approver_id' => $this->e['finHead']->id]);
            Leave::create([
                'employee_id' => $staff->id, 'leave_type_id' => $this->annual->id,
                'start_date' => '2027-01-05', 'end_date' => '2027-01-05', 'total_days' => 1, 'status' => Leave::STATUS_PENDING,
            ]);
        }

        // A non-HR approver: every row's approver and can.* go through the resolver.
        $this->as('finHead');
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/hr/leaves?per_page=100')->assertOk()->assertJsonCount(10, 'data');
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThan(25, $queries, "Listing 10 leaves ran {$queries} queries");
    }
}
