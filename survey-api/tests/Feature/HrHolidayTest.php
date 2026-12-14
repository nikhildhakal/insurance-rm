<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveType;
use App\Models\OfficeShift;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

/**
 * Holidays and working-day leave counting.
 * December 2026: the 1st is a Tuesday, the 5th and 12th are Saturdays.
 */
class HrHolidayTest extends HrTestCase
{
    private Employee $ram;

    private LeaveType $annual;

    private int $kathmandu;

    private int $pokhara;

    protected function setUp(): void
    {
        parent::setUp();
        $this->runHrMigrations();

        DB::table('fiscal_years')->insert(['fiscal_year' => '2083-084', 'start_date' => '2026-07-17', 'end_date' => '2027-07-16']);
        $this->kathmandu = DB::table('branches')->insertGetId(['branch_name_english' => 'Kathmandu']);
        $this->pokhara = DB::table('branches')->insertGetId(['branch_name_english' => 'Pokhara']);
        $this->annual = LeaveType::create(['name' => 'Annual Leave', 'allocated_days' => 20]);

        // Sunday to Friday; Saturday off.
        $shift = OfficeShift::create(collect(OfficeShift::DAYS)
            ->reject(fn ($d) => $d === 'saturday')
            ->mapWithKeys(fn ($d) => ["{$d}_in" => '10:00', "{$d}_out" => '17:00'])
            ->all() + ['shift_name' => 'Sun-Fri']);

        $this->ram = $this->makeEmployee('Ram', 'Shrestha', ['office_shift_id' => $shift->id, 'branch_id' => $this->kathmandu]);
        User::find($this->ram->id)->assignRole(Role::findByName('employee', 'sanctum'));

        Holiday::create(['name' => 'Company Day', 'start_date' => '2026-12-03', 'end_date' => '2026-12-03']);
        Holiday::create(['name' => 'Pokhara Fair', 'start_date' => '2026-12-04', 'end_date' => '2026-12-04', 'branch_id' => $this->pokhara]);
        Holiday::create(['name' => 'Draft', 'start_date' => '2026-12-02', 'end_date' => '2026-12-02', 'is_published' => false]);
    }

    private function asRam(): void
    {
        Sanctum::actingAs(User::find($this->ram->id), ['*'], 'sanctum');
    }

    public function test_leave_skips_weekly_offs_and_published_holidays_for_the_branch(): void
    {
        $this->asRam();
        $range = ['leave_type_id' => $this->annual->id, 'start_date' => '2026-12-01', 'end_date' => '2026-12-07'];

        // 7 days minus the company holiday (3rd) and Saturday (5th). The Pokhara holiday
        // and the unpublished draft do not apply.
        $this->postJson('/api/hr/leaves/preview', $range)
            ->assertOk()
            ->assertJsonPath('total_days', 5)
            ->assertJsonPath('excluded', [
                ['date' => '2026-12-03', 'reason' => 'Holiday: Company Day'],
                ['date' => '2026-12-05', 'reason' => 'Weekly off'],
            ]);

        $this->postJson('/api/hr/leaves', $range)->assertCreated()->assertJsonPath('total_days', '5.0');

        // A Pokhara employee also gets the 4th off.
        $this->ram->update(['branch_id' => $this->pokhara]);
        $this->postJson('/api/hr/leaves/preview', ['start_date' => '2026-12-20', 'end_date' => '2026-12-20'] + $range)
            ->assertJsonPath('total_days', 1);
        $this->postJson('/api/hr/leaves/preview', $range)->assertJsonPath('total_days', 4);
    }

    public function test_calendar_day_leave_types_count_every_day(): void
    {
        $maternity = LeaveType::create(['name' => 'Maternity Leave', 'allocated_days' => 98, 'counts_non_working_days' => true]);
        $this->asRam();

        $this->postJson('/api/hr/leaves', ['leave_type_id' => $maternity->id, 'start_date' => '2026-12-01', 'end_date' => '2026-12-07'])
            ->assertCreated()
            ->assertJsonPath('total_days', '7.0');
    }

    public function test_leave_on_non_working_days_only_is_refused(): void
    {
        $this->asRam();
        $data = ['leave_type_id' => $this->annual->id];

        $this->postJson('/api/hr/leaves', $data + ['start_date' => '2026-12-05', 'end_date' => '2026-12-05', 'half_day' => 'first_half'])
            ->assertUnprocessable()
            ->assertJsonPath('message', '2026-12-05 is not a working day (Weekly off).');
        $this->postJson('/api/hr/leaves', $data + ['start_date' => '2026-12-03', 'end_date' => '2026-12-03'])
            ->assertUnprocessable()
            ->assertJsonPath('message', '2026-12-03 is not a working day (Holiday: Company Day).');

        Holiday::create(['name' => 'Long Weekend', 'start_date' => '2026-12-13', 'end_date' => '2026-12-13']);
        $this->postJson('/api/hr/leaves', $data + ['start_date' => '2026-12-12', 'end_date' => '2026-12-13'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'There are no working days from 2026-12-12 to 2026-12-13.');

        // A half day on a working day is still 0.5.
        $this->postJson('/api/hr/leaves', $data + ['start_date' => '2026-12-01', 'end_date' => '2026-12-01', 'half_day' => 'second_half'])
            ->assertCreated()
            ->assertJsonPath('total_days', '0.5');
    }

    public function test_employee_without_office_shift_cannot_request_leave(): void
    {
        $this->ram->update(['office_shift_id' => null]);
        $this->asRam();
        $data = ['leave_type_id' => $this->annual->id, 'start_date' => '2026-12-01', 'end_date' => '2026-12-01'];

        $message = 'Ram Shrestha has no office shift. Ask HR to assign one before requesting leave.';
        $this->postJson('/api/hr/leaves/preview', $data)->assertUnprocessable()->assertJsonPath('message', $message);
        $this->postJson('/api/hr/leaves', $data)->assertUnprocessable()->assertJsonPath('message', $message);
        $this->assertDatabaseCount('leaves', 0);

        // Calendar-day types need a shift too.
        $unpaid = LeaveType::create(['name' => 'Unpaid', 'allocated_days' => null, 'counts_non_working_days' => true]);
        $this->postJson('/api/hr/leaves', ['leave_type_id' => $unpaid->id] + $data)->assertUnprocessable();
    }

    public function test_holiday_crud_permissions(): void
    {
        // Employees read published holidays only and cannot change them.
        $this->asRam();
        $this->getJson('/api/hr/holidays')->assertOk()->assertJsonCount(2);
        $this->postJson('/api/hr/holidays', ['name' => 'X', 'start_date' => '2027-01-01', 'end_date' => '2027-01-01'])->assertForbidden();

        $this->actingAsHrAdmin();
        $this->getJson('/api/hr/holidays')->assertJsonCount(3);
        $this->getJson("/api/hr/holidays?branch_id={$this->kathmandu}")->assertJsonCount(2);

        $this->postJson('/api/hr/holidays', ['name' => 'Bad', 'start_date' => '2027-01-02', 'end_date' => '2027-01-01'])
            ->assertJsonValidationErrors('end_date');

        $id = $this->postJson('/api/hr/holidays', [
            'name' => 'Festival', 'start_date' => '2027-01-01', 'end_date' => '2027-01-03', 'branch_id' => $this->pokhara,
        ])->assertCreated()
            ->assertJsonPath('start_date', '2027-01-01')
            ->assertJsonPath('branch.branch_name_english', 'Pokhara')
            ->assertJsonPath('is_published', true)
            ->json('id');

        $this->putJson("/api/hr/holidays/{$id}", ['name' => 'Festival', 'start_date' => '2027-01-01', 'end_date' => '2027-01-01', 'branch_id' => null])
            ->assertOk()->assertJsonPath('branch_id', null);
        $this->deleteJson("/api/hr/holidays/{$id}")->assertOk();
        $this->assertDatabaseMissing('holidays', ['id' => $id]);
    }
}
