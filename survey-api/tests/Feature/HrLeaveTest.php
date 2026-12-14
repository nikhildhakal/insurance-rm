<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use App\Models\Leave;
use App\Models\LeaveType;
use App\Models\OfficeShift;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;

class HrLeaveTest extends HrTestCase
{
    private Employee $ram;

    private User $hr;

    private LeaveType $annual;

    private LeaveType $unpaid;

    private int $fy;

    /** Works every day, so these tests count plain calendar days. */
    private int $allWeek;

    protected function setUp(): void
    {
        parent::setUp();
        $this->runHrMigrations();

        $this->fy = DB::table('fiscal_years')->insertGetId([
            'fiscal_year' => '2083-084', 'start_date' => '2026-07-17', 'end_date' => '2027-07-16',
        ]);
        $this->annual = LeaveType::create(['name' => 'Annual Leave', 'allocated_days' => 10]);
        $this->unpaid = LeaveType::create(['name' => 'Unpaid Leave', 'allocated_days' => null]);

        $this->allWeek = OfficeShift::create(collect(OfficeShift::DAYS)
            ->mapWithKeys(fn ($d) => ["{$d}_in" => '09:00', "{$d}_out" => '17:00'])
            ->all() + ['shift_name' => 'All Week'])->id;

        $this->ram = $this->makeEmployee('Ram', 'Shrestha', ['office_shift_id' => $this->allWeek]);
        User::find($this->ram->id)->assignRole(Role::findByName('employee', 'sanctum'));

        $this->hr = User::query()->forceCreate(['name' => 'HR Officer', 'email' => 'hr.officer@example.test', 'password' => 'x']);
        $this->hr->assignRole(Role::findByName('hr_admin', 'sanctum'));
    }

    private function asRam(): void
    {
        Sanctum::actingAs(User::find($this->ram->id), ['*'], 'sanctum');
    }

    private function asHr(): void
    {
        Sanctum::actingAs($this->hr, ['*'], 'sanctum');
    }

    private function requestLeave(array $data): TestResponse
    {
        return $this->postJson('/api/hr/leaves', $data + ['leave_type_id' => $this->annual->id]);
    }

    public function test_employee_requests_own_leave_and_server_counts_days(): void
    {
        $this->asRam();

        $this->requestLeave(['start_date' => '2026-12-01', 'end_date' => '2026-12-03', 'leave_reason' => 'Family event'])
            ->assertCreated()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('total_days', '3.0')
            ->assertJsonPath('employee_name', 'Ram Shrestha')
            ->assertJsonPath('fiscal_year_id', $this->fy)
            ->assertJsonPath('can.approve', false)
            ->assertJsonPath('can.cancel', true);

        // Cannot request for someone else without "manage leaves".
        $other = $this->makeEmployee('Sita', 'Gurung', ['office_shift_id' => $this->allWeek]);
        $this->requestLeave(['employee_id' => $other->id, 'start_date' => '2026-12-10', 'end_date' => '2026-12-10'])
            ->assertForbidden();
    }

    public function test_half_day_requests(): void
    {
        $this->asRam();

        $this->requestLeave(['start_date' => '2026-12-05', 'end_date' => '2026-12-05', 'half_day' => 'first_half'])
            ->assertCreated()
            ->assertJsonPath('total_days', '0.5')
            ->assertJsonPath('half_day', 'first_half');

        // The other half of the same day is allowed...
        $this->requestLeave(['start_date' => '2026-12-05', 'end_date' => '2026-12-05', 'half_day' => 'second_half'])
            ->assertCreated();

        // ...the same half again, or a full day over it, is not.
        $this->requestLeave(['start_date' => '2026-12-05', 'end_date' => '2026-12-05', 'half_day' => 'first_half'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'This overlaps another leave from 2026-12-05 to 2026-12-05.');
        $this->requestLeave(['start_date' => '2026-12-04', 'end_date' => '2026-12-06'])->assertUnprocessable();

        // A half day spans exactly one date; unknown halves are invalid.
        $this->requestLeave(['start_date' => '2026-12-08', 'end_date' => '2026-12-09', 'half_day' => 'first_half'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'A half-day leave must start and end on the same date.');
        $this->requestLeave(['start_date' => '2026-12-08', 'end_date' => '2026-12-08', 'half_day' => 'morning'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('half_day');
    }

    public function test_balance_counts_pending_and_approval_uses_days(): void
    {
        $this->asRam();
        $id = $this->requestLeave(['start_date' => '2026-12-01', 'end_date' => '2026-12-07'])->assertCreated()->json('id');

        // 10 allocated, 7 pending: 4 more days is too many.
        $this->requestLeave(['start_date' => '2027-01-01', 'end_date' => '2027-01-04'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Not enough Annual Leave: 4 day(s) requested, 3 available in 2083-084 (pending requests included).');

        // Untracked types have no limit.
        $this->postJson('/api/hr/leaves', ['leave_type_id' => $this->unpaid->id, 'start_date' => '2027-01-01', 'end_date' => '2027-01-20'])
            ->assertCreated();

        $this->asHr();
        $this->postJson("/api/hr/leaves/{$id}/approve", ['remarks' => 'Enjoy'])
            ->assertOk()
            ->assertJsonPath('status', 'approved')
            ->assertJsonPath('decided_by', 'HR Officer');

        $this->getJson("/api/hr/leaves/balances?employee_id={$this->ram->id}")
            ->assertOk()
            ->assertJsonPath('fiscal_year.name', '2083-084')
            ->assertJsonPath('balances.0.leave_type', 'Annual Leave')
            ->assertJsonPath('balances.0.allocated_days', 10)
            ->assertJsonPath('balances.0.used_days', 7)
            ->assertJsonPath('balances.0.remaining_days', 3)
            ->assertJsonPath('balances.1.leave_type', 'Unpaid Leave')
            ->assertJsonPath('balances.1.tracked', false)
            ->assertJsonPath('balances.1.pending_days', 20);

        // Deciding twice is refused.
        $this->postJson("/api/hr/leaves/{$id}/approve")->assertUnprocessable();
        $this->postJson("/api/hr/leaves/{$id}/reject", ['remarks' => 'x'])->assertUnprocessable();
    }

    public function test_nobody_decides_their_own_leave(): void
    {
        // HR officer who is also an employee.
        Employee::create(['id' => $this->hr->id, 'first_name' => 'HR', 'last_name' => 'Officer', 'office_shift_id' => $this->allWeek]);
        $this->hr->assignRole(Role::findByName('employee', 'sanctum'));
        $this->asHr();

        $id = $this->requestLeave(['start_date' => '2026-12-01', 'end_date' => '2026-12-01'])
            ->assertCreated()
            ->assertJsonPath('can.approve', false)
            ->json('id');

        $this->postJson("/api/hr/leaves/{$id}/approve")->assertForbidden();
        $this->postJson("/api/hr/leaves/{$id}/reject", ['remarks' => 'no'])->assertForbidden();

        // Super admins bypass policies, but the rule still holds.
        $boss = User::query()->forceCreate(['name' => 'Boss', 'email' => 'boss@example.test', 'password' => 'x']);
        $boss->assignRole(Role::findByName('super_admin', 'sanctum'));
        Employee::create(['id' => $boss->id, 'first_name' => 'Boss', 'office_shift_id' => $this->allWeek]);
        Sanctum::actingAs($boss, ['*'], 'sanctum');
        $own = $this->requestLeave(['start_date' => '2026-12-02', 'end_date' => '2026-12-02'])->assertCreated()->json('id');
        $this->postJson("/api/hr/leaves/{$own}/approve")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'You cannot approve your own leave request.');

        // Someone else can approve it.
        $this->postJson("/api/hr/leaves/{$id}/approve")->assertOk();
        $this->assertSame(Leave::STATUS_PENDING, Leave::find($own)->status);
    }

    public function test_reject_needs_reason_and_cancel_rules(): void
    {
        $this->asRam();
        $pending = $this->requestLeave(['start_date' => '2026-12-01', 'end_date' => '2026-12-01'])->json('id');
        $toApprove = $this->requestLeave(['start_date' => '2026-12-10', 'end_date' => '2026-12-11'])->json('id');
        $toReject = $this->requestLeave(['start_date' => '2026-12-20', 'end_date' => '2026-12-20'])->json('id');

        // Employees cannot decide.
        $this->postJson("/api/hr/leaves/{$toApprove}/approve")->assertForbidden();

        $this->asHr();
        $this->postJson("/api/hr/leaves/{$toReject}/reject")->assertUnprocessable()->assertJsonValidationErrors('remarks');
        $this->postJson("/api/hr/leaves/{$toReject}/reject", ['remarks' => 'Year-end closing'])
            ->assertOk()->assertJsonPath('status', 'rejected')->assertJsonPath('remarks', 'Year-end closing');
        $this->postJson("/api/hr/leaves/{$toApprove}/approve")->assertOk();
        $this->assertSame('2.0', EmployeeLeaveBalance::firstOrFail()->used_days);

        // The employee can withdraw a pending request, but not cancel an approved one.
        $this->asRam();
        $this->postJson("/api/hr/leaves/{$pending}/cancel")->assertOk()->assertJsonPath('status', 'cancelled');
        $this->postJson("/api/hr/leaves/{$toApprove}/cancel")->assertForbidden();

        // HR cancelling an approved leave returns its days.
        $this->asHr();
        $this->postJson("/api/hr/leaves/{$toApprove}/cancel", ['remarks' => 'Trip postponed'])->assertOk();
        $this->assertSame('0.0', EmployeeLeaveBalance::firstOrFail()->used_days);
        $this->postJson("/api/hr/leaves/{$toApprove}/cancel")->assertUnprocessable();
    }

    public function test_hr_can_request_for_employee_and_lists_are_scoped(): void
    {
        $sita = $this->makeEmployee('Sita', 'Gurung', ['office_shift_id' => $this->allWeek]);
        $this->asHr();
        $this->requestLeave(['employee_id' => $sita->id, 'start_date' => '2026-12-01', 'end_date' => '2026-12-01'])
            ->assertCreated()
            ->assertJsonPath('requested_by', 'HR Officer')
            ->assertJsonPath('can.approve', true);

        $this->asRam();
        $this->requestLeave(['start_date' => '2026-12-02', 'end_date' => '2026-12-02'])->assertCreated();
        $this->getJson('/api/hr/leaves')->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.employee_name', 'Ram Shrestha');
        $this->getJson("/api/hr/leaves/balances?employee_id={$sita->id}")->assertForbidden();

        $this->asHr();
        $this->getJson('/api/hr/leaves')->assertJsonPath('total', 2);
        $this->getJson("/api/hr/leaves?employee_id={$sita->id}&status=pending")->assertJsonPath('total', 1);
        $this->getJson('/api/hr/leaves?from=2026-12-02&to=2026-12-31')->assertJsonPath('total', 1);
    }

    public function test_fiscal_year_boundaries_and_inactive_records(): void
    {
        $this->asRam();
        $this->requestLeave(['start_date' => '2027-07-15', 'end_date' => '2027-07-18'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'The leave crosses the end of fiscal year 2083-084. Please split it into two requests.');
        $this->requestLeave(['start_date' => '2028-01-01', 'end_date' => '2028-01-01'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'No fiscal year is set up for 2028-01-01.');

        $this->annual->update(['is_active' => false]);
        $this->requestLeave(['start_date' => '2026-12-01', 'end_date' => '2026-12-01'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'The leave type "Annual Leave" is no longer in use.');
    }

    public function test_leave_types_and_balance_overrides(): void
    {
        $this->asRam();
        $this->getJson('/api/hr/leave-types')->assertOk()->assertJsonCount(2);
        $this->postJson('/api/hr/leave-types', ['name' => 'Sick Leave'])->assertForbidden();

        $this->asHr();
        $sick = $this->postJson('/api/hr/leave-types', ['name' => 'Sick Leave', 'allocated_days' => 12])
            ->assertCreated()->json('id');
        $this->postJson('/api/hr/leave-types', ['name' => 'Sick Leave'])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson('/api/hr/leave-types', ['name' => 'Odd', 'allocated_days' => 1.3])->assertJsonValidationErrors('allocated_days');

        // Ram gets 15 annual days this year instead of the default 10.
        $this->putJson('/api/hr/leave-balances', [
            'employee_id' => $this->ram->id, 'leave_type_id' => $this->annual->id, 'fiscal_year_id' => $this->fy, 'allocated_days' => 15,
        ])->assertOk()->assertJsonPath('allocated_days', '15.0')->assertJsonPath('remaining_days', '15.0');

        $leave = $this->requestLeave(['employee_id' => $this->ram->id, 'start_date' => '2026-12-01', 'end_date' => '2026-12-12'])
            ->assertCreated()->json('id');
        $this->postJson("/api/hr/leaves/{$leave}/approve")->assertOk();

        // Cannot cut the allowance below what is already used.
        $this->putJson('/api/hr/leave-balances', [
            'employee_id' => $this->ram->id, 'leave_type_id' => $this->annual->id, 'fiscal_year_id' => $this->fy, 'allocated_days' => 10,
        ])->assertUnprocessable()->assertJsonValidationErrors('allocated_days');

        // Types with history are kept; unused ones can go.
        $this->deleteJson("/api/hr/leave-types/{$this->annual->id}")->assertUnprocessable();
        $this->deleteJson("/api/hr/leave-types/{$sick}")->assertOk();
    }
}
