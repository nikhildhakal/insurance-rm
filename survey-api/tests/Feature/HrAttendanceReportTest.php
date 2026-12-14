<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Leave;
use App\Models\LeaveType;
use App\Models\OfficeShift;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

/**
 * HR attendance reports: /api/hr/attendance/{lookups,daily,monthly}.
 *
 * November 2026: the 1st is a Sunday; "today" is Wednesday the 25th.
 */
class HrAttendanceReportTest extends HrTestCase
{
    private Employee $ram;

    private Employee $sita;

    private Employee $hari;

    protected function setUp(): void
    {
        parent::setUp();
        $this->runHrMigrations();
        config(['hr.attendance.timezone' => 'Asia/Kathmandu']);
        $this->travelTo(CarbonImmutable::parse('2026-11-25 10:00', 'Asia/Kathmandu'));

        $days = [];
        foreach (['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'] as $day) {
            $days["{$day}_in"] = '09:00:00';
            $days["{$day}_out"] = '17:00:00';
        }
        $shift = OfficeShift::create(['shift_name' => 'Sun-Fri'] + $days); // Saturday off

        DB::table('branches')->insert([['id' => 1, 'branch_name_english' => 'Head Office'], ['id' => 2, 'branch_name_english' => 'Pokhara']]);

        $this->ram = $this->makeEmployee('Ram', 'Shrestha', ['office_shift_id' => $shift->id, 'branch_id' => 1, 'staff_id' => 'E-1']);
        $this->sita = $this->makeEmployee('Sita', 'Gurung', ['office_shift_id' => $shift->id, 'branch_id' => 2]);
        $this->hari = $this->makeEmployee('Hari', 'Thapa', ['office_shift_id' => $shift->id, 'branch_id' => 2, 'joining_date' => '2026-11-20']);

        Attendance::create(['employee_id' => $this->ram->id, 'attendance_date' => '2026-11-02', 'clock_in' => '09:10:00', 'clock_out' => '17:00:00',
            'clock_in_out' => false, 'time_late' => '00:10', 'total_work' => '07:50']);
        Attendance::create(['employee_id' => $this->ram->id, 'attendance_date' => '2026-11-25', 'clock_in' => '09:30:00',
            'clock_in_out' => true, 'time_late' => '00:30', 'clock_in_photo' => 'attendance/x.jpg']);

        Leave::create(['employee_id' => $this->sita->id, 'leave_type_id' => LeaveType::create(['name' => 'Sick', 'allocated_days' => 5])->id,
            'start_date' => '2026-11-03', 'end_date' => '2026-11-04', 'total_days' => 2, 'status' => Leave::STATUS_APPROVED]);
        Holiday::create(['name' => 'Festival', 'start_date' => '2026-11-06', 'end_date' => '2026-11-06']);
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    private function row(array $rows, Employee $employee): array
    {
        return collect($rows)->firstWhere('employee_id', $employee->id);
    }

    public function test_monthly_grid_marks_present_leave_holiday_off_absent_and_not_employed_days(): void
    {
        $this->actingAsHrAdmin();

        $res = $this->getJson('/api/hr/attendance/monthly?month=2026-11')
            ->assertOk()
            ->assertJsonCount(30, 'days')
            ->assertJsonPath('days.0', ['date' => '2026-11-01', 'day' => '01', 'weekday' => 'Sun'])
            ->assertJsonCount(3, 'rows');

        $ram = $this->row($res->json('rows'), $this->ram);
        $this->assertSame(['02' => 'P', '03' => 'A', '06' => 'H', '07' => 'O', '25' => 'P', '26' => ''],
            array_intersect_key($ram['days'], array_flip(['02', '03', '06', '07', '25', '26'])));
        $this->assertSame(2, $ram['worked_days']);
        $this->assertSame('07:50', $ram['total_worked_hours']);
        $this->assertSame('Head Office', $ram['branch']);

        $sita = $this->row($res->json('rows'), $this->sita);
        $this->assertSame(['L', 'L'], [$sita['days']['03'], $sita['days']['04']]);
        $this->assertSame(2, $sita['leave_days']);
        $this->assertSame(0, $sita['worked_days']);

        $hari = $this->row($res->json('rows'), $this->hari);
        $this->assertSame(['-', 'A'], [$hari['days']['19'], $hari['days']['20']]);
    }

    public function test_monthly_filters_by_branch_and_employee(): void
    {
        $this->actingAsHrAdmin();

        $this->getJson('/api/hr/attendance/monthly?month=2026-11&branch_id=1')
            ->assertOk()->assertJsonCount(1, 'rows')->assertJsonPath('rows.0.employee_name', 'Ram Shrestha');

        $this->getJson("/api/hr/attendance/monthly?month=2026-11&employee_id={$this->sita->id}")
            ->assertOk()->assertJsonCount(1, 'rows')->assertJsonPath('rows.0.employee_name', 'Sita Gurung');

        // Hari had not joined yet in October.
        $this->getJson('/api/hr/attendance/monthly?month=2026-10&branch_id=2')
            ->assertOk()->assertJsonCount(1, 'rows');
    }

    public function test_daily_defaults_to_today_and_lists_check_ins_plus_everyone_else(): void
    {
        $this->actingAsHrAdmin();

        $res = $this->getJson('/api/hr/attendance/daily')
            ->assertOk()
            ->assertJsonPath('date', '2026-11-25')
            ->assertJsonPath('summary', ['employees' => 3, 'present' => 1, 'absent' => 2, 'on_leave' => 0, 'late' => 1, 'checked_in_now' => 1])
            ->assertJsonCount(3, 'rows');

        $ram = $this->row($res->json('rows'), $this->ram);
        $this->assertSame('Present', $ram['status']);
        $this->assertSame('09:30', $ram['clock_in']);
        $this->assertTrue($ram['is_open']);
        $this->assertStringEndsWith('/storage/attendance/x.jpg', $ram['clock_in_photo_url']);
        $this->assertSame('Absent', $this->row($res->json('rows'), $this->sita)['status']);
    }

    public function test_daily_shows_leave_and_holiday_statuses_and_skips_not_yet_joined(): void
    {
        $this->actingAsHrAdmin();

        $res = $this->getJson('/api/hr/attendance/daily?date=2026-11-03')->assertOk()->assertJsonCount(2, 'rows');
        $this->assertSame('On Leave', $this->row($res->json('rows'), $this->sita)['status']);
        $this->assertSame('Absent', $this->row($res->json('rows'), $this->ram)['status']);
        $res->assertJsonPath('summary.on_leave', 1);

        $this->getJson('/api/hr/attendance/daily?date=2026-11-06&branch_id=1')
            ->assertOk()->assertJsonCount(1, 'rows')->assertJsonPath('rows.0.status', 'Holiday');
    }

    public function test_reports_require_view_attendances(): void
    {
        $user = User::findOrFail($this->ram->id);
        $user->assignRole(Role::findByName('employee', 'sanctum'));
        Sanctum::actingAs($user, ['*'], 'sanctum');

        $this->getJson('/api/hr/attendance/daily')->assertForbidden();
        $this->getJson('/api/hr/attendance/monthly')->assertForbidden();
        $this->getJson('/api/hr/attendance/lookups')->assertForbidden();
    }

    public function test_lookups_list_filter_options(): void
    {
        $this->actingAsHrAdmin();

        $this->getJson('/api/hr/attendance/lookups')
            ->assertOk()
            ->assertJsonCount(2, 'branches')
            ->assertJsonCount(3, 'employees')
            ->assertJsonPath('today', '2026-11-25');
    }
}
