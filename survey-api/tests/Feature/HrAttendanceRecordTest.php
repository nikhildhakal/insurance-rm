<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\OfficeShift;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

/**
 * HR managing attendance by hand: /api/hr/attendance/records.
 * 2026-11-25 is a Wednesday; the shift is 09:00–17:00.
 */
class HrAttendanceRecordTest extends HrTestCase
{
    private const URL = '/api/hr/attendance/records';

    private Employee $ram;

    protected function setUp(): void
    {
        parent::setUp();
        $this->runHrMigrations();
        Storage::fake('public');
        config(['hr.attendance.timezone' => 'Asia/Kathmandu']);
        $this->travelTo(CarbonImmutable::parse('2026-11-25 18:00', 'Asia/Kathmandu'));

        $shift = OfficeShift::create(['shift_name' => 'Day', 'tuesday_in' => '09:00:00', 'tuesday_out' => '17:00:00',
            'wednesday_in' => '09:00:00', 'wednesday_out' => '17:00:00']);
        $this->ram = $this->makeEmployee('Ram', 'Shrestha', ['office_shift_id' => $shift->id]);
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    public function test_hr_adds_a_session_and_durations_are_calculated(): void
    {
        $hr = $this->actingAsHrAdmin();

        $this->postJson(self::URL, ['employee_id' => $this->ram->id, 'attendance_date' => '2026-11-25', 'clock_in' => '09:15', 'clock_out' => '16:45'])
            ->assertCreated()
            ->assertJsonPath('clock_in', '09:15')
            ->assertJsonPath('clock_out', '16:45')
            ->assertJsonPath('time_late', '00:15')
            ->assertJsonPath('early_leaving', '00:15')
            ->assertJsonPath('total_work', '07:30')
            ->assertJsonPath('is_open', false)
            ->assertJsonPath('edited_by', 'HR');

        $this->assertSame($hr->id, Attendance::first()->edited_by);
    }

    public function test_editing_one_session_recalculates_the_whole_day(): void
    {
        $this->actingAsHrAdmin();
        $first = $this->postJson(self::URL, ['employee_id' => $this->ram->id, 'attendance_date' => '2026-11-25', 'clock_in' => '09:30', 'clock_out' => '13:00'])->json('id');
        $second = $this->postJson(self::URL, ['employee_id' => $this->ram->id, 'attendance_date' => '2026-11-25', 'clock_in' => '14:00', 'clock_out' => '18:30'])
            ->assertJsonPath('total_rest', '01:00')
            ->assertJsonPath('time_late', '00:00')
            ->json('id');

        // Move the first check-in earlier: no longer late, and the day now has overtime.
        $this->putJson(self::URL."/{$first}", ['clock_in' => '08:00', 'clock_out' => '13:00'])
            ->assertOk()
            ->assertJsonPath('time_late', '00:00')
            ->assertJsonPath('total_work', '05:00');

        // 5h + 4h30 = 9h30 against an 8h shift.
        $this->assertSame('01:30', Attendance::find($second)->overtime);
        $this->assertSame('00:00', Attendance::find($first)->overtime);
    }

    public function test_rejects_overlaps_reversed_times_future_dates_and_two_open_sessions(): void
    {
        $this->actingAsHrAdmin();
        $base = ['employee_id' => $this->ram->id, 'attendance_date' => '2026-11-25'];
        $this->postJson(self::URL, $base + ['clock_in' => '09:00', 'clock_out' => '12:00'])->assertCreated();

        $this->postJson(self::URL, $base + ['clock_in' => '11:00', 'clock_out' => '13:00'])
            ->assertUnprocessable()->assertJsonValidationErrors('clock_in');
        $this->postJson(self::URL, $base + ['clock_in' => '14:00', 'clock_out' => '13:00'])
            ->assertUnprocessable()->assertJsonValidationErrors('clock_out');
        $this->postJson(self::URL, ['employee_id' => $this->ram->id, 'attendance_date' => '2026-11-26', 'clock_in' => '09:00'])
            ->assertUnprocessable()->assertJsonValidationErrors('attendance_date');

        $this->postJson(self::URL, $base + ['clock_in' => '13:00'])->assertCreated()->assertJsonPath('is_open', true);
        $this->postJson(self::URL, $base + ['clock_in' => '08:00'])
            ->assertUnprocessable()->assertJsonValidationErrors('clock_out');

        $this->assertSame(2, Attendance::count());
    }

    public function test_edit_keeps_the_day_and_checks_overlaps_against_it(): void
    {
        $this->actingAsHrAdmin();
        $base = ['employee_id' => $this->ram->id, 'attendance_date' => '2026-11-25'];
        $first = $this->postJson(self::URL, $base + ['clock_in' => '09:00', 'clock_out' => '12:00'])->json('id');
        $this->postJson(self::URL, $base + ['clock_in' => '13:00', 'clock_out' => '17:00'])->assertCreated();

        $this->putJson(self::URL."/{$first}", ['attendance_date' => '2026-11-24', 'clock_in' => '09:00', 'clock_out' => '12:00'])
            ->assertUnprocessable()->assertJsonValidationErrors('attendance_date');
        $this->putJson(self::URL."/{$first}", ['clock_in' => '09:00', 'clock_out' => '13:30'])
            ->assertUnprocessable()->assertJsonValidationErrors('clock_in');

        $this->putJson(self::URL."/{$first}", ['clock_in' => '09:00', 'clock_out' => '12:30'])
            ->assertOk()
            ->assertJsonPath('attendance_date', '2026-11-25')
            ->assertJsonPath('clock_out', '12:30');
    }

    public function test_delete_soft_deletes_the_row_removes_only_photos_and_recalculates(): void
    {
        $hr = $this->actingAsHrAdmin();
        Storage::disk('public')->put('attendance/1/in.jpg', 'x');
        $first = Attendance::create(['employee_id' => $this->ram->id, 'attendance_date' => '2026-11-25', 'clock_in' => '09:00:00',
            'clock_out' => '12:00:00', 'clock_in_photo' => 'attendance/1/in.jpg', 'clock_in_latitude' => 27.7, 'clock_in_longitude' => 85.3]);
        $second = $this->postJson(self::URL, ['employee_id' => $this->ram->id, 'attendance_date' => '2026-11-25', 'clock_in' => '13:00', 'clock_out' => '17:00'])->json('id');

        $this->deleteJson(self::URL."/{$first->id}")->assertOk();

        // Gone from every list and from the day's calculations...
        $this->assertNull(Attendance::find($first->id));
        $this->assertSame('04:00', Attendance::find($second)->time_late);
        $this->getJson(self::URL."?employee_id={$this->ram->id}&from=2026-11-25&to=2026-11-25")->assertJsonCount(1, 'records');
        $this->deleteJson(self::URL."/{$first->id}")->assertNotFound();

        // ...but the row and its data stay; only the photo file is removed.
        $this->assertSoftDeleted('attendances', ['id' => $first->id]);
        $kept = Attendance::withTrashed()->findOrFail($first->id);
        $this->assertSame('09:00:00', $kept->clock_in);
        $this->assertSame('12:00:00', $kept->clock_out);
        $this->assertSame('27.7000000', $kept->clock_in_latitude);
        $this->assertNull($kept->clock_in_photo);
        $this->assertSame($hr->id, $kept->edited_by);
        Storage::disk('public')->assertMissing('attendance/1/in.jpg');
    }

    public function test_deleted_session_no_longer_blocks_adding_one_at_that_time(): void
    {
        $this->actingAsHrAdmin();
        $base = ['employee_id' => $this->ram->id, 'attendance_date' => '2026-11-25', 'clock_in' => '09:00', 'clock_out' => '12:00'];
        $id = $this->postJson(self::URL, $base)->json('id');
        $this->deleteJson(self::URL."/{$id}")->assertOk();

        $this->postJson(self::URL, $base)->assertCreated();
    }

    public function test_index_lists_one_employees_range(): void
    {
        $this->actingAsHrAdmin();
        foreach (['2026-10-31', '2026-11-02', '2026-11-25'] as $date) {
            Attendance::create(['employee_id' => $this->ram->id, 'attendance_date' => $date, 'clock_in' => '09:00:00']);
        }

        $this->getJson(self::URL."?employee_id={$this->ram->id}&from=2026-11-01&to=2026-11-25")
            ->assertOk()
            ->assertJsonCount(2, 'records')
            ->assertJsonPath('records.0.attendance_date', '2026-11-25');

        $this->getJson(self::URL.'?from=2026-11-01&to=2026-11-25')->assertUnprocessable()->assertJsonValidationErrors('employee_id');
    }

    public function test_requires_manage_attendances(): void
    {
        $user = User::findOrFail($this->ram->id);
        $user->assignRole(Role::findByName('employee', 'sanctum'));
        Sanctum::actingAs($user, ['*'], 'sanctum');
        $row = Attendance::create(['employee_id' => $this->ram->id, 'attendance_date' => '2026-11-25', 'clock_in' => '09:00:00']);

        $this->getJson(self::URL."?employee_id={$this->ram->id}&from=2026-11-01&to=2026-11-25")->assertForbidden();
        $this->postJson(self::URL, ['employee_id' => $this->ram->id, 'attendance_date' => '2026-11-25', 'clock_in' => '10:00'])->assertForbidden();
        $this->putJson(self::URL."/{$row->id}", ['clock_in' => '08:00'])->assertForbidden();
        $this->deleteJson(self::URL."/{$row->id}")->assertForbidden();
        $this->getJson('/api/hr/attendance/lookups')->assertForbidden();
    }
}
