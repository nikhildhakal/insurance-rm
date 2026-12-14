<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\IpSetting;
use App\Models\OfficeShift;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

/**
 * Employee self-service attendance: /api/hr/me/attendance (+ clock-in / clock-out).
 */
class HrAttendanceTest extends HrTestCase
{
    private Employee $ram;

    private Employee $sita;

    protected function setUp(): void
    {
        parent::setUp();
        $this->runHrMigrations();
        Storage::fake('public');
        config(['hr.attendance.timezone' => 'Asia/Kathmandu']);

        $shift = OfficeShift::create(['shift_name' => 'Day', 'wednesday_in' => '09:00:00', 'wednesday_out' => '17:00:00']);
        $this->ram = $this->makeEmployee('Ram', 'Shrestha', ['office_shift_id' => $shift->id]);
        $this->sita = $this->makeEmployee('Sita', 'Gurung', ['office_shift_id' => $shift->id]);
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    private function actingAsEmployee(Employee $employee): User
    {
        $user = User::findOrFail($employee->id);
        $user->assignRole(Role::findByName('employee', 'sanctum'));
        Sanctum::actingAs($user, ['*'], 'sanctum');

        return $user;
    }

    /** 2026-11-25 is a Wednesday. */
    private function at(string $time): void
    {
        $this->travelTo(CarbonImmutable::parse("2026-11-25 {$time}", 'Asia/Kathmandu'));
    }

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'latitude' => 27.7172453,
            'longitude' => 85.3239605,
            'photo' => UploadedFile::fake()->image('selfie.jpg', 320, 240),
        ];
    }

    public function test_late_check_in_then_early_check_out_records_location_photo_and_durations(): void
    {
        $this->actingAsEmployee($this->ram);

        $this->at('09:20');
        $in = $this->post('/api/hr/me/attendance/clock-in', $this->payload(), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('attendance.clock_in', '09:20')
            ->assertJsonPath('attendance.time_late', '00:20')
            ->assertJsonPath('attendance.is_open', true)
            ->assertJsonPath('today.is_clocked_in', true)
            ->assertJsonPath('today.shift.in', '09:00');

        $row = Attendance::findOrFail($in->json('attendance.id'));
        $this->assertSame('2026-11-25', $row->attendance_date->toDateString());
        $this->assertSame('27.7172453', $row->clock_in_latitude);
        $this->assertSame('85.3239605', $row->clock_in_longitude);
        Storage::disk('public')->assertExists($row->clock_in_photo);
        $this->assertStringStartsWith("attendance/{$this->ram->id}/2026-11/", $row->clock_in_photo);

        $this->at('16:30');
        $this->post('/api/hr/me/attendance/clock-out', $this->payload(['latitude' => 27.7, 'longitude' => 85.3]), ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('attendance.clock_out', '16:30')
            ->assertJsonPath('attendance.total_work', '07:10')
            ->assertJsonPath('attendance.early_leaving', '00:30')
            ->assertJsonPath('attendance.overtime', '00:00')
            ->assertJsonPath('attendance.is_open', false)
            ->assertJsonPath('today.is_clocked_in', false)
            ->assertJsonPath('today.total_work', '07:10');

        Storage::disk('public')->assertExists($row->fresh()->clock_out_photo);
    }

    public function test_second_session_records_rest_and_overtime_beyond_shift_length(): void
    {
        $this->actingAsEmployee($this->ram);
        $post = fn (string $uri) => $this->post($uri, $this->payload(), ['Accept' => 'application/json']);

        $this->at('08:30');
        $post('/api/hr/me/attendance/clock-in')->assertCreated()->assertJsonPath('attendance.time_late', '00:00');
        $this->at('13:00');
        $post('/api/hr/me/attendance/clock-out')->assertOk()->assertJsonPath('attendance.total_work', '04:30');

        $this->at('13:45');
        $post('/api/hr/me/attendance/clock-in')->assertCreated()
            ->assertJsonPath('attendance.total_rest', '00:45')
            ->assertJsonPath('attendance.time_late', '00:00');

        $this->at('18:00');
        $post('/api/hr/me/attendance/clock-out')->assertOk()
            ->assertJsonPath('attendance.total_work', '04:15')
            ->assertJsonPath('attendance.early_leaving', '00:00')
            // 8h45m worked against an 8h shift.
            ->assertJsonPath('attendance.overtime', '00:45')
            ->assertJsonPath('today.total_work', '08:45')
            ->assertJsonCount(2, 'today.sessions');
    }

    public function test_cannot_check_in_twice_or_check_out_without_checking_in(): void
    {
        $this->actingAsEmployee($this->ram);
        $this->at('09:00');

        $this->post('/api/hr/me/attendance/clock-out', $this->payload(), ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('attendance');

        $this->post('/api/hr/me/attendance/clock-in', $this->payload(), ['Accept' => 'application/json'])->assertCreated();
        $this->post('/api/hr/me/attendance/clock-in', $this->payload(), ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('attendance');

        $this->assertSame(1, Attendance::count());
    }

    public function test_location_and_photo_are_required(): void
    {
        $this->actingAsEmployee($this->ram);

        $this->postJson('/api/hr/me/attendance/clock-in', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['latitude', 'longitude', 'photo']);

        $this->post('/api/hr/me/attendance/clock-in', $this->payload([
            'latitude' => 120,
            'photo' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
        ]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['latitude', 'photo']);

        $this->assertSame(0, Attendance::count());
    }

    public function test_user_without_permission_or_employee_record_is_refused(): void
    {
        $stranger = User::query()->forceCreate(['name' => 'X', 'email' => 'x@example.test', 'password' => 'x']);
        Sanctum::actingAs($stranger, ['*'], 'sanctum');
        $this->getJson('/api/hr/me/attendance')->assertForbidden();
        $this->post('/api/hr/me/attendance/clock-in', $this->payload(), ['Accept' => 'application/json'])->assertForbidden();

        $stranger->assignRole(Role::findByName('employee', 'sanctum'));
        $this->getJson('/api/hr/me/attendance')->assertNotFound();
    }

    public function test_ip_based_employee_must_check_in_from_an_office_ip(): void
    {
        $this->ram->update(['attendance_type' => 'ip_based']);
        $this->actingAsEmployee($this->ram);
        $this->at('09:00');

        $this->post('/api/hr/me/attendance/clock-in', $this->payload(), ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('attendance');

        IpSetting::create(['name' => 'Head office', 'ip_address' => '127.0.0.1']);
        $this->post('/api/hr/me/attendance/clock-in', $this->payload(), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('today.requires_office_ip', true);
    }

    public function test_month_view_lists_only_own_records_of_that_month(): void
    {
        $this->actingAsEmployee($this->ram);
        $this->at('10:00');
        foreach ([[$this->ram, '2026-11-03'], [$this->ram, '2026-10-30'], [$this->sita, '2026-11-04']] as [$employee, $date]) {
            Attendance::create(['employee_id' => $employee->id, 'attendance_date' => $date, 'clock_in' => '09:00:00', 'clock_in_out' => false]);
        }

        $this->getJson('/api/hr/me/attendance')
            ->assertOk()
            ->assertJsonPath('month', '2026-11')
            ->assertJsonPath('today.date', '2026-11-25')
            ->assertJsonCount(1, 'records')
            ->assertJsonPath('records.0.attendance_date', '2026-11-03');

        $this->getJson('/api/hr/me/attendance?month=2026-10')
            ->assertOk()
            ->assertJsonCount(1, 'records')
            ->assertJsonPath('records.0.attendance_date', '2026-10-30');
    }

    public function test_employee_dashboard_includes_todays_attendance(): void
    {
        $this->actingAsEmployee($this->ram);
        $this->at('09:00');
        $this->post('/api/hr/me/attendance/clock-in', $this->payload(), ['Accept' => 'application/json'])->assertCreated();

        $this->getJson('/api/hr/me')
            ->assertOk()
            ->assertJsonPath('can.clock_attendance', true)
            ->assertJsonPath('attendance_today.is_clocked_in', true)
            ->assertJsonPath('attendance_today.first_clock_in', '09:00');
    }
}
