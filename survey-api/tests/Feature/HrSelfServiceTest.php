<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\Role;
use App\Models\Travel;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

/**
 * Employee self-service: /api/hr/me (dashboard) and /api/hr/me/travels.
 */
class HrSelfServiceTest extends HrTestCase
{
    private Employee $ram;

    private Employee $sita;

    protected function setUp(): void
    {
        parent::setUp();
        $this->runHrMigrations();
        $this->ram = $this->makeEmployee('Ram', 'Shrestha', ['staff_id' => 'E-001']);
        $this->sita = $this->makeEmployee('Sita', 'Gurung');
        DB::table('fiscal_years')->insert([
            'fiscal_year' => 'FY-NOW',
            'start_date' => now()->subMonths(3)->toDateString(),
            'end_date' => now()->addMonths(9)->toDateString(),
        ]);
        LeaveType::create(['name' => 'Annual Leave', 'allocated_days' => 10]);
    }

    private function actingAsEmployee(Employee $employee): User
    {
        $user = User::findOrFail($employee->id);
        $user->assignRole(Role::findByName('employee', 'sanctum'));
        Sanctum::actingAs($user, ['*'], 'sanctum');

        return $user;
    }

    public function test_employee_sees_own_profile_balances_and_recent_travels_only(): void
    {
        $this->actingAsEmployee($this->ram);
        Travel::create(['employee_id' => $this->ram->id, 'purpose_of_visit' => 'Workshop', 'place_of_visit' => 'Pokhara', 'start_date' => '2026-12-01', 'end_date' => '2026-12-03']);
        Travel::create(['employee_id' => $this->sita->id, 'purpose_of_visit' => 'Audit', 'place_of_visit' => 'Butwal', 'start_date' => '2026-12-01', 'end_date' => '2026-12-02']);

        $this->getJson('/api/hr/me')
            ->assertOk()
            ->assertJsonPath('profile.full_name', 'Ram Shrestha')
            ->assertJsonPath('profile.staff_id', 'E-001')
            ->assertJsonPath('can.request_leave', true)
            ->assertJsonPath('can.request_travel', true)
            ->assertJsonPath('fiscal_year.name', 'FY-NOW')
            ->assertJsonPath('leave_balances.0.leave_type', 'Annual Leave')
            ->assertJsonCount(1, 'recent_travels')
            ->assertJsonPath('recent_travels.0.place_of_visit', 'Pokhara')
            ->assertJsonCount(1, 'lookups.leave_types');
    }

    public function test_user_without_employee_record_or_permission_is_refused(): void
    {
        $stranger = User::query()->forceCreate(['name' => 'X', 'email' => 'x@example.test', 'password' => 'x']);
        Sanctum::actingAs($stranger, ['*'], 'sanctum');
        $this->getJson('/api/hr/me')->assertForbidden();

        $stranger->assignRole(Role::findByName('employee', 'sanctum'));
        $this->getJson('/api/hr/me')->assertNotFound();
    }

    public function test_employee_requests_own_travel_as_pending(): void
    {
        $this->actingAsEmployee($this->ram);

        $this->postJson('/api/hr/me/travels', [
            'employee_id' => $this->sita->id, // ignored: always the signed-in employee
            'status' => 'approved',           // ignored: always pending
            'purpose_of_visit' => 'Client visit',
            'place_of_visit' => 'Biratnagar',
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-12',
            'travel_mode' => 'bus',
            'expected_budget' => 5000,
        ])->assertCreated()->assertJsonPath('status', 'pending');

        $travel = Travel::sole();
        $this->assertSame($this->ram->id, $travel->employee_id);
        $this->assertSame('pending', $travel->status);

        $this->postJson('/api/hr/me/travels', ['place_of_visit' => 'X', 'start_date' => '2026-12-10', 'end_date' => '2026-12-01'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['purpose_of_visit', 'end_date']);
    }

    public function test_travel_request_needs_permission(): void
    {
        Sanctum::actingAs(User::findOrFail($this->ram->id), ['*'], 'sanctum');

        $this->postJson('/api/hr/me/travels', [
            'purpose_of_visit' => 'Client visit', 'place_of_visit' => 'Biratnagar',
            'start_date' => '2026-12-10', 'end_date' => '2026-12-12',
        ])->assertForbidden();
    }

    public function test_employee_can_read_own_profile_but_not_others(): void
    {
        $this->actingAsEmployee($this->ram);

        $this->getJson("/api/hr/employees/{$this->ram->id}")->assertOk()->assertJsonPath('full_name', 'Ram Shrestha');
        $this->getJson("/api/hr/employees/{$this->ram->id}/contacts")->assertOk();
        $this->getJson('/api/hr/employees/options')->assertOk();
        $this->getJson('/api/hr/lookups')->assertOk()->assertJsonPath('employees', []);

        $this->getJson("/api/hr/employees/{$this->sita->id}")->assertForbidden();
        $this->getJson("/api/hr/employees/{$this->sita->id}/contacts")->assertForbidden();
        $this->getJson('/api/hr/employees')->assertForbidden();
        $this->putJson("/api/hr/employees/{$this->ram->id}", ['first_name' => 'Hacked'])->assertForbidden();
    }

    public function test_profile_reads_need_a_permission(): void
    {
        Sanctum::actingAs(User::findOrFail($this->ram->id), ['*'], 'sanctum');

        $this->getJson("/api/hr/employees/{$this->ram->id}")->assertForbidden();
        $this->getJson('/api/hr/lookups')->assertForbidden();
    }

    public function test_hr_admin_still_reads_any_profile_and_full_lookups(): void
    {
        $this->actingAsHrAdmin();

        $this->getJson("/api/hr/employees/{$this->sita->id}")->assertOk();
        $this->getJson('/api/hr/lookups')->assertOk()->assertJsonCount(2, 'employees');
    }
}
