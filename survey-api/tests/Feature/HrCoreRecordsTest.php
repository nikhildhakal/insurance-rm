<?php

namespace Tests\Feature;

use App\Models\AwardType;
use App\Models\Employee;
use App\Models\Role;
use App\Models\TravelType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

/**
 * Core HR record API: /api/hr/core/{resource}.
 */
class HrCoreRecordsTest extends HrTestCase
{
    private Employee $ram;

    private Employee $sita;

    protected function setUp(): void
    {
        parent::setUp();
        $this->runHrMigrations();
        $this->ram = $this->makeEmployee('Ram', 'Shrestha', ['staff_id' => 'E-001']);
        $this->sita = $this->makeEmployee('Sita', 'Gurung');
    }

    public function test_hr_admin_can_add_list_edit_and_delete_each_record_type(): void
    {
        $this->actingAsHrAdmin();
        $type = AwardType::create(['name' => 'Best Staff']);
        $employee = ['employee_id' => $this->ram->id];

        $cases = [
            'promotions' => [$employee + ['promotion_title' => 'Officer', 'promotion_date' => '2026-12-01'], 'promotion_title', 'Senior Officer'],
            'awards' => [$employee + ['award_type_id' => $type->id, 'award_date' => '2026-12-01', 'cash' => 500], 'gift', 'Watch'],
            'transfers' => [$employee + ['to_branch_id' => DB::table('branches')->insertGetId(['branch_name_english' => 'Pokhara']), 'transfer_date' => '2026-12-01'], 'description', 'Moved'],
            'resignations' => [$employee + ['resignation_date' => '2026-12-31'], 'description', 'Personal'],
            'complaints' => [['complaint_from' => $this->sita->id, 'complaint_against' => $this->ram->id, 'complaint_title' => 'Late', 'complaint_date' => '2026-12-01'], 'status', 'solved'],
            'warnings' => [$employee + ['subject' => 'Attendance', 'warning_date' => '2026-12-01', 'status' => null], 'status', 'solved'],
            'terminations' => [$employee + ['notice_date' => '2026-12-01', 'termination_date' => '2026-12-31'], 'description', 'Misconduct'],
            'travels' => [$employee + ['purpose_of_visit' => 'Workshop', 'place_of_visit' => 'Pokhara', 'start_date' => '2026-12-01', 'end_date' => '2026-12-03'], 'status', 'first_level_approval'],
        ];

        foreach ($cases as $resource => [$data, $field, $newValue]) {
            $url = "/api/hr/core/{$resource}";
            $id = $this->postJson($url, $data)->assertCreated()->json('id');

            $this->getJson($url)->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $id);
            $this->putJson("{$url}/{$id}", [...$data, $field => $newValue])->assertOk()->assertJsonPath($field, $newValue);
            $this->deleteJson("{$url}/{$id}")->assertOk();
            $this->getJson($url)->assertJsonPath('total', 0);
        }
    }

    public function test_list_includes_relations_and_filters_by_employee_status_and_date(): void
    {
        $this->actingAsHrAdmin();
        $url = '/api/hr/core/complaints';
        $this->postJson($url, ['complaint_from' => $this->sita->id, 'complaint_against' => $this->ram->id, 'complaint_title' => 'A', 'complaint_date' => '2026-11-01'])->assertCreated();
        $this->postJson($url, ['complaint_from' => $this->ram->id, 'complaint_against' => $this->sita->id, 'complaint_title' => 'B', 'complaint_date' => '2026-12-01', 'status' => 'solved'])->assertCreated();
        $other = $this->makeEmployee('Hari', 'Thapa');
        $this->postJson($url, ['complaint_from' => $other->id, 'complaint_against' => $this->sita->id, 'complaint_title' => 'C', 'complaint_date' => '2026-12-05'])->assertCreated();

        // Newest first, with both employees.
        $this->getJson($url)
            ->assertJsonPath('data.0.complaint_title', 'C')
            ->assertJsonPath('data.1.complainant.staff_id', 'E-001')
            ->assertJsonPath('data.2.accused.first_name', 'Ram');
        // An employee filter matches either side of a complaint.
        $this->getJson("{$url}?employee_id={$this->ram->id}")->assertJsonPath('total', 2);
        $this->getJson("{$url}?status=unsolved")->assertJsonPath('total', 2);
        $this->getJson("{$url}?from=2026-12-01&to=2026-12-02")->assertJsonPath('total', 1)->assertJsonPath('data.0.complaint_title', 'B');

        $this->postJson($url, ['complaint_from' => $this->ram->id, 'complaint_against' => $this->ram->id, 'complaint_title' => 'X', 'complaint_date' => '2026-12-01'])
            ->assertUnprocessable()->assertJsonValidationErrors('complaint_against');
    }

    public function test_transfer_records_current_placement_and_moves_the_employee(): void
    {
        $this->actingAsHrAdmin();
        $claims = DB::table('hr_departments')->insertGetId(['name' => 'Claims']);
        $finance = DB::table('hr_departments')->insertGetId(['name' => 'Finance']);
        $ktm = DB::table('branches')->insertGetId(['branch_name_english' => 'Kathmandu']);
        $this->ram->update(['hr_department_id' => $claims, 'branch_id' => $ktm]);

        $this->postJson('/api/hr/core/transfers', ['employee_id' => $this->ram->id, 'transfer_date' => '2026-12-01'])
            ->assertUnprocessable()->assertJsonValidationErrors('to_hr_department_id');

        $this->postJson('/api/hr/core/transfers', ['employee_id' => $this->ram->id, 'to_hr_department_id' => $finance, 'transfer_date' => '2026-12-01'])
            ->assertCreated()
            ->assertJsonPath('from_department.name', 'Claims')
            ->assertJsonPath('to_department.name', 'Finance')
            ->assertJsonPath('from_branch.branch_name_english', 'Kathmandu')
            ->assertJsonPath('to_branch', null);

        // Department changes; the branch stays because none was chosen.
        $this->assertSame([$finance, $ktm], [$this->ram->fresh()->hr_department_id, $this->ram->fresh()->branch_id]);
    }

    public function test_resignation_and_termination_set_and_clear_exit_date(): void
    {
        $this->actingAsHrAdmin();

        $id = $this->postJson('/api/hr/core/resignations', ['employee_id' => $this->ram->id, 'notice_date' => '2026-12-01', 'resignation_date' => '2026-12-31'])
            ->assertCreated()->json('id');
        $this->assertSame('2026-12-31', $this->ram->fresh()->exit_date->toDateString());

        $this->putJson("/api/hr/core/resignations/{$id}", ['employee_id' => $this->ram->id, 'resignation_date' => '2027-01-15'])->assertOk();
        $this->assertSame('2027-01-15', $this->ram->fresh()->exit_date->toDateString());

        // Moving the record to another employee clears it from the first.
        $this->putJson("/api/hr/core/resignations/{$id}", ['employee_id' => $this->sita->id, 'resignation_date' => '2027-01-15'])->assertOk();
        $this->assertNull($this->ram->fresh()->exit_date);
        $this->assertSame('2027-01-15', $this->sita->fresh()->exit_date->toDateString());

        $this->deleteJson("/api/hr/core/resignations/{$id}")->assertOk();
        $this->assertNull($this->sita->fresh()->exit_date);

        $this->postJson('/api/hr/core/terminations', ['employee_id' => $this->ram->id, 'notice_date' => '2027-01-10', 'termination_date' => '2027-01-01'])
            ->assertUnprocessable()->assertJsonValidationErrors('notice_date');
        $tid = $this->postJson('/api/hr/core/terminations', ['employee_id' => $this->ram->id, 'notice_date' => '2026-12-01', 'termination_date' => '2026-12-20'])
            ->assertCreated()->json('id');
        $this->assertSame('2026-12-20', $this->ram->fresh()->exit_date->toDateString());

        // An exit date changed by hand afterwards is left alone on delete.
        $this->ram->update(['exit_date' => '2027-02-01']);
        $this->deleteJson("/api/hr/core/terminations/{$tid}")->assertOk();
        $this->assertSame('2027-02-01', $this->ram->fresh()->exit_date->toDateString());
    }

    public function test_travel_defaults_validates_and_filters_by_status(): void
    {
        $this->actingAsHrAdmin();
        $url = '/api/hr/core/travels';
        $type = TravelType::where('name', 'Company Arranged')->firstOrFail();
        $base = ['employee_id' => $this->ram->id, 'purpose_of_visit' => 'Team workshop', 'place_of_visit' => 'Operations Hub'];

        $this->postJson($url, $base + [
            'travel_type_id' => $type->id, 'start_date' => '2026-11-10', 'end_date' => '2026-11-12',
            'expected_budget' => 250, 'travel_mode' => 'plane', 'status' => null,
        ])->assertCreated()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('expected_budget', '250.00')
            ->assertJsonPath('travel_type.name', 'Company Arranged')
            ->assertJsonPath('employee.staff_id', 'E-001');
        $this->postJson($url, $base + ['start_date' => '2026-12-01', 'end_date' => '2026-12-01', 'status' => 'approved'])->assertCreated();

        $this->getJson("{$url}?status=pending")->assertJsonPath('total', 1)->assertJsonPath('data.0.start_date', '2026-11-10');
        $this->getJson("{$url}?status=solved")->assertUnprocessable();
        $this->getJson('/api/hr/core/awards?status=pending')->assertUnprocessable();

        $this->postJson($url, $base + ['start_date' => '2026-12-05', 'end_date' => '2026-12-01', 'travel_mode' => 'By Bus', 'status' => 'done'])
            ->assertUnprocessable()->assertJsonValidationErrors(['end_date', 'travel_mode', 'status']);
        $this->postJson($url, ['employee_id' => $this->ram->id, 'start_date' => '2026-12-01', 'end_date' => '2026-12-01'])
            ->assertUnprocessable()->assertJsonValidationErrors(['purpose_of_visit', 'place_of_visit']);

        // An arrangement type in use cannot be deleted from HR settings.
        $this->deleteJson("/api/hr/settings/travel-types/{$type->id}")->assertUnprocessable();
        $this->getJson('/api/hr/settings/travel-types')->assertOk()->assertJsonPath('0.travels_count', 1);
    }

    public function test_view_permission_lists_but_cannot_change_and_others_are_forbidden(): void
    {
        $viewer = User::query()->forceCreate(['name' => 'V', 'email' => 'viewer@example.test', 'password' => 'x']);
        $viewer->givePermissionTo(Permission::findByName('view awards', 'sanctum'));
        Sanctum::actingAs($viewer, ['*'], 'sanctum');

        $this->getJson('/api/hr/core/awards')->assertOk();
        $this->postJson('/api/hr/core/awards', ['employee_id' => $this->ram->id, 'award_date' => '2026-12-01'])->assertForbidden();
        $this->getJson('/api/hr/core/warnings')->assertForbidden();
        $this->getJson('/api/hr/core/unknown')->assertNotFound();

        $employee = User::query()->forceCreate(['name' => 'E', 'email' => 'emp@example.test', 'password' => 'x']);
        $employee->assignRole(Role::findByName('employee', 'sanctum'));
        Sanctum::actingAs($employee, ['*'], 'sanctum');
        $this->getJson('/api/hr/core/promotions')->assertForbidden();
    }

    public function test_hr_lookups_include_record_types(): void
    {
        $this->actingAsHrAdmin();
        AwardType::create(['name' => 'Best Staff']);

        $this->getJson('/api/hr/lookups')
            ->assertOk()
            ->assertJsonPath('award_types.0.name', 'Best Staff')
            ->assertJsonPath('warning_types', [])
            ->assertJsonPath('termination_types', [])
            ->assertJsonPath('travel_types.0.name', 'Company Arranged');
    }
}
