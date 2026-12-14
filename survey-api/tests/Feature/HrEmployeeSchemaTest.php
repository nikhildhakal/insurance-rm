<?php

namespace Tests\Feature;

use App\Models\Award;
use App\Models\AwardType;
use App\Models\Branch;
use App\Models\Complaint;
use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use App\Models\Leave;
use App\Models\LeaveType;
use App\Models\Promotion;
use App\Models\Resignation;
use App\Models\Role;
use App\Models\Termination;
use App\Models\TerminationType;
use App\Models\Transfer;
use App\Models\User;
use App\Models\Warning;
use App\Models\WarningType;
use App\Services\Hr\EmployeeSync;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

class HrEmployeeSchemaTest extends HrTestCase
{
    public function test_employee_shares_user_id_and_links_to_lookups(): void
    {
        $this->runHrMigrations();

        $user = User::query()->forceCreate(['name' => 'Ram Shrestha', 'email' => 'ram@example.test', 'password' => 'x']);
        $branch = Branch::query()->create(['branch_name_english' => 'Kathmandu']);
        $deptId = DB::table('hr_departments')->insertGetId(['name' => 'Finance', 'is_active' => true]);

        $employee = Employee::create([
            'id' => $user->id,
            'first_name' => 'Ram',
            'last_name' => 'Shrestha',
            'branch_id' => $branch->id,
            'hr_department_id' => $deptId,
        ]);

        $this->assertSame($user->id, $employee->id);
        $this->assertSame('Ram Shrestha', $user->employee->full_name);
        $this->assertSame('Finance', $employee->department->name);
        $this->assertSame('Kathmandu', $employee->branch->branch_name_english);

        // Deleting the user row removes the employee (shared key, cascade).
        DB::table('users')->where('id', $user->id)->delete();
        $this->assertSame(0, DB::table('employees')->count());
    }

    public function test_employee_requires_existing_user(): void
    {
        $this->runHrMigrations();

        $this->expectException(QueryException::class);
        Employee::create(['id' => 999, 'first_name' => 'Ghost']);
    }

    public function test_hr_roles_are_added_without_touching_existing_roles(): void
    {
        $before = Role::query()->orderBy('id')->get(['id', 'name', 'guard_name'])->toArray();

        $this->runHrMigrations();

        $after = Role::query()->whereIn('id', array_column($before, 'id'))->orderBy('id')->get(['id', 'name', 'guard_name'])->toArray();
        $this->assertSame($before, $after);

        $hrAdmin = Role::findByName('hr_admin', 'sanctum');
        $this->assertTrue($hrAdmin->hasPermissionTo('manage employees'));
        $this->assertTrue(Role::findByName('admin', 'sanctum')->hasPermissionTo('view employees'));
        $this->assertTrue(Role::findByName('employee', 'sanctum')->hasPermissionTo('view own employee profile'));
        $this->assertFalse(Role::findByName('surveyor', 'sanctum')->hasPermissionTo('view employees'));

        $this->assertEqualsCanonicalizing(
            ['hr_admin', 'employee'],
            Role::findByName('admin', 'sanctum')->assignableRoles()->pluck('name')->all()
        );
    }

    public function test_hr_dashboard_returns_kpis_and_breakdowns(): void
    {
        $this->runHrMigrations();

        $hr = User::query()->forceCreate(['name' => 'HR', 'email' => 'hr@example.test', 'password' => 'x']);
        $hr->assignRole(Role::findByName('hr_admin', 'sanctum'));

        $branch = Branch::query()->create(['branch_name_english' => 'Pokhara']);
        $deptId = DB::table('hr_departments')->insertGetId(['name' => 'Claims', 'is_active' => true]);
        foreach (['a', 'b'] as $i => $suffix) {
            $user = User::query()->forceCreate(['name' => $suffix, 'email' => "{$suffix}@example.test", 'password' => 'x']);
            Employee::create([
                'id' => $user->id,
                'first_name' => strtoupper($suffix),
                'gender' => 'Female',
                'branch_id' => $branch->id,
                'hr_department_id' => $deptId,
                'joining_date' => now()->toDateString(),
                'is_active' => $i === 0,
            ]);
        }

        Sanctum::actingAs($hr, ['*'], 'sanctum');

        $this->getJson('/api/hr/dashboard')
            ->assertOk()
            ->assertJsonPath('kpis.total_employees', 2)
            ->assertJsonPath('kpis.active_employees', 1)
            ->assertJsonPath('kpis.inactive_employees', 1)
            ->assertJsonPath('kpis.joined_this_month', 2)
            ->assertJsonPath('by_department.0.label', 'Claims')
            ->assertJsonPath('by_department.0.total', 2)
            ->assertJsonPath('by_branch.0.label', 'Pokhara')
            ->assertJsonPath('by_gender.0.label', 'Female')
            ->assertJsonCount(2, 'recent_joiners')
            ->assertJsonPath('kpis.branches', 1)
            ->assertJsonPath('kpis.branches_with_employees', 1)
            ->assertJsonPath('kpis.present_today', 0)
            ->assertJsonPath('kpis.pending_leaves', 0)
            ->assertJsonPath('kpis.pending_travels', 0)
            ->assertJsonPath('kpis.vehicles', 0);

        $this->getJson('/api/hr/lookups')
            ->assertOk()
            ->assertJsonPath('departments.0.name', 'Claims')
            ->assertJsonPath('branches.0.branch_name_english', 'Pokhara');
    }

    public function test_hr_dashboard_forbidden_without_permission(): void
    {
        $this->runHrMigrations();

        $surveyor = User::query()->forceCreate(['name' => 'S', 'email' => 's@example.test', 'password' => 'x']);
        $surveyor->assignRole(Role::findByName('surveyor', 'sanctum'));
        Sanctum::actingAs($surveyor, ['*'], 'sanctum');

        $this->getJson('/api/hr/dashboard')->assertForbidden();
    }

    public function test_editing_user_keeps_every_selected_role(): void
    {
        $this->runHrMigrations();
        foreach (['users', 'user_profiles'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->string('company_name')->nullable());
        }
        $editUser = Permission::findOrCreate('edit user', 'sanctum');

        $admin = User::query()->forceCreate(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'x']);
        $admin->assignRole(Role::findByName('admin', 'sanctum'));
        Role::findByName('admin', 'sanctum')->givePermissionTo($editUser);
        Sanctum::actingAs($admin, ['*'], 'sanctum');

        $user = User::query()->forceCreate(['name' => 'Surveyor', 'email' => 'surveyor@example.test', 'password' => 'x']);
        $user->assignRole(Role::findByName('surveyor', 'sanctum'));

        $this->putJson("/api/users/{$user->id}", [
            'name' => 'Surveyor',
            'email' => 'surveyor@example.test',
            'roles' => ['surveyor', 'employee'],
        ])->assertOk();

        $this->assertEqualsCanonicalizing(['surveyor', 'employee'], $user->fresh()->getRoleNames()->all());
    }

    public function test_hr_settings_department_crud_and_validation(): void
    {
        $this->runHrMigrations();
        $this->actingAsHrAdmin();

        $id = $this->postJson('/api/hr/settings/departments', ['name' => 'Claims', 'is_active' => true])
            ->assertCreated()
            ->assertJsonPath('name', 'Claims')
            ->assertJsonPath('employees_count', 0)
            ->json('id');

        $this->postJson('/api/hr/settings/departments', ['name' => 'Claims'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->putJson("/api/hr/settings/departments/{$id}", ['name' => 'Claims Dept', 'is_active' => false])
            ->assertOk()
            ->assertJsonPath('name', 'Claims Dept')
            ->assertJsonPath('is_active', false);

        // Same designation name is allowed in different departments, not twice in one.
        $other = $this->postJson('/api/hr/settings/departments', ['name' => 'Finance'])->json('id');
        $this->postJson('/api/hr/settings/designations', ['name' => 'Officer', 'hr_department_id' => $id])->assertCreated();
        $this->postJson('/api/hr/settings/designations', ['name' => 'Officer', 'hr_department_id' => $other])->assertCreated();
        $this->postJson('/api/hr/settings/designations', ['name' => 'Officer', 'hr_department_id' => $id])
            ->assertUnprocessable();

        $this->getJson('/api/hr/settings/designations')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.department.name', 'Claims Dept');

        $this->getJson('/api/hr/settings/unknown')->assertNotFound();
    }

    public function test_hr_settings_office_shift_keeps_single_default(): void
    {
        $this->runHrMigrations();
        $this->actingAsHrAdmin();

        $first = $this->postJson('/api/hr/settings/office-shifts', [
            'shift_name' => 'Day', 'is_default' => true, 'sunday_in' => '10:00', 'sunday_out' => '17:00:00',
        ])->assertCreated()->json('id');

        $this->postJson('/api/hr/settings/office-shifts', ['shift_name' => 'Night', 'sunday_in' => '25:00'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sunday_in');

        $this->postJson('/api/hr/settings/office-shifts', ['shift_name' => 'Night', 'is_default' => true])
            ->assertCreated();

        $this->assertFalse((bool) DB::table('office_shifts')->where('id', $first)->value('is_default'));
        $this->assertSame(1, DB::table('office_shifts')->where('is_default', true)->count());
    }

    public function test_hr_settings_delete_blocked_while_in_use(): void
    {
        $this->runHrMigrations();
        $this->actingAsHrAdmin();

        $statusId = $this->postJson('/api/hr/settings/employee-statuses', ['title' => 'Permanent'])->json('id');
        $unusedId = $this->postJson('/api/hr/settings/employee-statuses', ['title' => 'Probation'])->json('id');

        $user = User::query()->forceCreate(['name' => 'E', 'email' => 'e@example.test', 'password' => 'x']);
        Employee::create(['id' => $user->id, 'first_name' => 'E', 'employee_status_id' => $statusId]);

        $this->deleteJson("/api/hr/settings/employee-statuses/{$statusId}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Cannot delete: assigned to 1 employee(s). Reassign them first.');
        $this->deleteJson("/api/hr/settings/employee-statuses/{$unusedId}")->assertOk();

        $this->assertSame(['Permanent'], DB::table('employee_statuses')->pluck('title')->all());
    }

    public function test_hr_settings_award_warning_and_termination_types(): void
    {
        $this->runHrMigrations();
        $this->actingAsHrAdmin();
        $employee = $this->makeEmployee('Ram', 'Shrestha');

        $cases = [
            'award-types' => fn ($id) => Award::create(['employee_id' => $employee->id, 'award_type_id' => $id, 'award_date' => '2026-12-01']),
            'warning-types' => fn ($id) => Warning::create(['employee_id' => $employee->id, 'warning_type_id' => $id, 'subject' => 'Late', 'warning_date' => '2026-12-01']),
            'termination-types' => fn ($id) => Termination::create(['employee_id' => $employee->id, 'termination_type_id' => $id, 'notice_date' => '2026-12-01', 'termination_date' => '2026-12-31']),
        ];
        $usedBy = ['award-types' => 'awards', 'warning-types' => 'warnings', 'termination-types' => 'terminations'];

        foreach ($cases as $resource => $use) {
            $url = "/api/hr/settings/{$resource}";
            $id = $this->postJson($url, ['name' => 'First'])->assertCreated()->json('id');
            $this->postJson($url, ['name' => 'First'])->assertUnprocessable()->assertJsonValidationErrors('name');
            $this->postJson($url, ['name' => ''])->assertUnprocessable();
            $this->putJson("{$url}/{$id}", ['name' => 'Renamed'])->assertOk()->assertJsonPath('name', 'Renamed');

            $use($id);
            $relation = $usedBy[$resource];
            $this->getJson($url)->assertOk()->assertJsonPath("0.{$relation}_count", 1);
            $this->deleteJson("{$url}/{$id}")
                ->assertUnprocessable()
                ->assertJsonPath('message', 'Cannot delete: used by 1 '.rtrim($relation, 's').'(s).');

            $unused = $this->postJson($url, ['name' => 'Unused'])->json('id');
            $this->deleteJson("{$url}/{$unused}")->assertOk();
            $this->getJson($url)->assertJsonCount(1);
        }
    }

    public function test_hr_settings_forbidden_for_employee_role(): void
    {
        $this->runHrMigrations();

        $user = User::query()->forceCreate(['name' => 'E', 'email' => 'emp@example.test', 'password' => 'x']);
        $user->assignRole(Role::findByName('employee', 'sanctum'));
        Sanctum::actingAs($user, ['*'], 'sanctum');

        $this->getJson('/api/hr/settings/departments')->assertForbidden();
        $this->postJson('/api/hr/settings/departments', ['name' => 'X'])->assertForbidden();
        $this->getJson('/api/hr/settings/award-types')->assertForbidden();
    }

    public function test_employee_list_filters_search_and_paginates(): void
    {
        $this->runHrMigrations();
        $this->actingAsHrAdmin();

        $claims = DB::table('hr_departments')->insertGetId(['name' => 'Claims', 'is_active' => true]);
        $finance = DB::table('hr_departments')->insertGetId(['name' => 'Finance', 'is_active' => true]);
        $this->makeEmployee('Ram', 'Shrestha', ['hr_department_id' => $claims, 'staff_id' => 'EMP-1']);
        $this->makeEmployee('Sita', 'Gurung', ['hr_department_id' => $claims, 'is_active' => false]);
        $this->makeEmployee('Hari', 'Shrestha', ['hr_department_id' => $finance]);

        $this->getJson('/api/hr/employees?per_page=2')
            ->assertOk()
            ->assertJsonPath('total', 3)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Hari Shrestha');

        $this->getJson("/api/hr/employees?hr_department_id={$claims}")->assertJsonPath('total', 2);
        $this->getJson("/api/hr/employees?hr_department_id={$claims}&is_active=1")
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.department', 'Claims');
        $this->getJson('/api/hr/employees?search=ram shre')
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.staff_id', 'EMP-1');
        $this->getJson('/api/hr/employees?search=shrestha&sort_by=first_name&sort_direction=desc')
            ->assertJsonPath('data.0.name', 'Ram Shrestha');
    }

    public function test_create_employee_with_new_login_account(): void
    {
        $this->runHrMigrations();
        $this->actingAsHrAdmin();
        $deptId = DB::table('hr_departments')->insertGetId(['name' => 'Claims', 'is_active' => true]);

        $response = $this->postJson('/api/hr/employees', [
            'account_email' => 'new.hire@example.test',
            'password' => 'secret-pass',
            'first_name' => 'New',
            'last_name' => 'Hire',
            'staff_id' => 'EMP-9',
            'hr_department_id' => $deptId,
            'joining_date' => '2026-11-01',
            'basic_salary' => null,
            'is_active' => true,
        ])->assertCreated()
            ->assertJsonPath('full_name', 'New Hire')
            ->assertJsonPath('account.email', 'new.hire@example.test')
            ->assertJsonPath('account.roles.0', 'employee')
            ->assertJsonPath('department.name', 'Claims')
            ->assertJsonMissingPath('user');

        $user = User::find($response->json('id'));
        $this->assertSame('New Hire', $user->name);
        $this->assertTrue(Hash::check('secret-pass', $user->password));
        $this->assertSame('0.00', (string) Employee::find($user->id)->basic_salary);

        $this->postJson('/api/hr/employees', ['account_email' => 'new.hire@example.test', 'first_name' => 'Dup'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('account_email');
        $this->postJson('/api/hr/employees', ['account_email' => 'x@example.test', 'first_name' => 'Dup', 'staff_id' => 'EMP-9'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('staff_id');
    }

    public function test_create_employee_linking_existing_user(): void
    {
        $this->runHrMigrations();
        $this->actingAsHrAdmin();

        $existing = User::query()->forceCreate(['name' => 'Staff Member', 'email' => 'staff@example.test', 'password' => 'x']);
        $this->makeEmployee('Already', 'Employee');

        $available = $this->getJson('/api/hr/employees/available-users?search=staff')->assertOk()->json();
        $this->assertSame([$existing->id], array_column($available, 'id'));

        $this->postJson('/api/hr/employees', ['user_id' => $existing->id, 'first_name' => 'Staff', 'last_name' => 'Member'])
            ->assertCreated()
            ->assertJsonPath('id', $existing->id)
            ->assertJsonPath('account.email', 'staff@example.test');

        $this->postJson('/api/hr/employees', ['user_id' => $existing->id, 'first_name' => 'Again'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.user_id.0', 'This user already has an employee record.');
    }

    public function test_update_employee_syncs_account_and_validates_dates(): void
    {
        $this->runHrMigrations();
        $this->actingAsHrAdmin();
        $employee = $this->makeEmployee('Old', 'Name', ['staff_id' => 'EMP-1']);
        $this->makeEmployee('Other', 'Person', ['staff_id' => 'EMP-2']);

        $this->putJson("/api/hr/employees/{$employee->id}", [
            'first_name' => 'New',
            'last_name' => 'Name',
            'staff_id' => 'EMP-1',
            'account_email' => 'renamed@example.test',
            'joining_date' => '2026-01-01',
            'exit_date' => '2026-12-31',
        ])->assertOk()
            ->assertJsonPath('full_name', 'New Name')
            ->assertJsonPath('exit_date', '2026-12-31')
            ->assertJsonPath('account.email', 'renamed@example.test');
        $this->assertSame('New Name', User::find($employee->id)->name);

        $this->putJson("/api/hr/employees/{$employee->id}", [
            'first_name' => 'New', 'joining_date' => '2026-05-01', 'exit_date' => '2026-01-01',
        ])->assertUnprocessable()->assertJsonValidationErrors('exit_date');

        $this->putJson("/api/hr/employees/{$employee->id}", ['first_name' => 'New', 'staff_id' => 'EMP-2'])
            ->assertUnprocessable()->assertJsonValidationErrors('staff_id');

        $this->getJson("/api/hr/employees/{$employee->id}")
            ->assertOk()
            ->assertJsonPath('staff_id', 'EMP-1');
    }

    public function test_employee_structured_address_is_validated_and_returned(): void
    {
        $this->runHrMigrations();
        $this->actingAsHrAdmin();

        $morang = DB::table('districts')->insertGetId(['name' => 'Morang', 'province_id' => 1]);
        $kathmandu = DB::table('districts')->insertGetId(['name' => 'Kathmandu', 'province_id' => 3]);
        $biratnagar = DB::table('municipalities')->insertGetId(['name' => 'Biratnagar', 'district_id' => $morang]);
        $kmc = DB::table('municipalities')->insertGetId(['name' => 'Kathmandu Metropolitan', 'district_id' => $kathmandu]);

        $address = [
            'province_id' => 1, 'district_id' => $morang, 'local_level_id' => $biratnagar,
            'ward_no' => '5', 'tole' => 'Main Road', 'house_no' => '12',
            'latitude' => 26.4525, 'longitude' => 87.2718, 'location_name' => 'Biratnagar, Morang',
        ];

        $id = $this->postJson('/api/hr/employees', ['account_email' => 'addr@example.test', 'first_name' => 'Addr'] + $address)
            ->assertCreated()
            ->assertJsonPath('province_name', 'Koshi')
            ->assertJsonPath('district_name', 'Morang')
            ->assertJsonPath('local_level_name', 'Biratnagar')
            ->assertJsonPath('tole', 'Main Road')
            ->assertJsonPath('latitude', '26.4525000')
            ->json('id');

        // Local level must belong to the chosen district; province must be 1-7.
        $this->putJson("/api/hr/employees/{$id}", ['first_name' => 'Addr', 'district_id' => $morang, 'local_level_id' => $kmc])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('local_level_id');
        $this->putJson("/api/hr/employees/{$id}", ['first_name' => 'Addr', 'province_id' => 8])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('province_id');

        // Clearing the address works.
        $this->putJson("/api/hr/employees/{$id}", ['first_name' => 'Addr', 'province_id' => null, 'district_id' => null, 'local_level_id' => null])
            ->assertOk()
            ->assertJsonPath('district_name', null);

        $this->assertFalse(Schema::hasColumn('employees', 'city'));
    }

    private function sync(): EmployeeSync
    {
        return app(EmployeeSync::class);
    }

    public function test_gaining_employee_role_creates_record_from_user_and_profile_data(): void
    {
        $this->runHrMigrations();

        $morang = DB::table('districts')->insertGetId(['name' => 'Morang', 'province_id' => 1]);
        $biratnagar = DB::table('municipalities')->insertGetId(['name' => 'Biratnagar', 'district_id' => $morang]);
        $branch = Branch::query()->create(['branch_name_english' => 'Biratnagar']);
        $deptId = DB::table('hr_departments')->insertGetId(['name' => 'Claims', 'is_active' => true]);
        $officer = DB::table('designations')->insertGetId(['name' => 'Claims Officer', 'hr_department_id' => $deptId, 'is_active' => true]);

        $user = User::query()->forceCreate([
            'name' => 'Ram Bahadur Shrestha', 'email' => 'ram@example.test', 'password' => 'x', 'branch_id' => $branch->id,
        ]);
        DB::table('user_profiles')->insert(['user_id' => $user->id, 'phone' => '9800000001', 'designation' => 'claims officer']);
        DB::table('surveyor_profiles')->insert([
            'user_id' => $user->id, 'district_id' => $morang, 'municipality_id' => $biratnagar, 'ward_no' => '7', 'street' => 'Traffic Chowk',
        ]);

        $user->assignRole(Role::findByName('employee', 'sanctum'));
        $employee = $this->sync()->syncAfterRoleChange($user->fresh(), hadRole: false);

        $this->assertSame($user->id, $employee->id);
        $this->assertSame(
            [
                'first_name' => 'Ram', 'last_name' => 'Bahadur Shrestha', 'email' => 'ram@example.test',
                'contact_no' => '9800000001', 'branch_id' => $branch->id, 'designation_id' => $officer,
                'province_id' => 1, 'district_id' => $morang, 'local_level_id' => $biratnagar,
                'ward_no' => '7', 'tole' => 'Traffic Chowk', 'is_active' => true,
            ],
            $employee->fresh()->only(['first_name', 'last_name', 'email', 'contact_no', 'branch_id', 'designation_id',
                'province_id', 'district_id', 'local_level_id', 'ward_no', 'tole', 'is_active']),
        );
    }

    public function test_role_removal_deactivates_and_regrant_reactivates_without_overwriting(): void
    {
        $this->runHrMigrations();
        $role = Role::findByName('employee', 'sanctum');
        $user = User::query()->forceCreate(['name' => 'Sita Gurung', 'email' => 'sita@example.test', 'password' => 'x']);

        $user->assignRole($role);
        $this->sync()->syncAfterRoleChange($user, hadRole: false);
        Employee::find($user->id)->update(['first_name' => 'Sita (HR)', 'staff_id' => 'EMP-7']);

        // Unrelated edit while role kept: HR's inactive decision is respected.
        Employee::find($user->id)->update(['is_active' => false]);
        $this->sync()->syncAfterRoleChange($user, hadRole: true);
        $this->assertFalse(Employee::find($user->id)->is_active);
        Employee::find($user->id)->update(['is_active' => true]);

        $user->removeRole($role);
        $this->sync()->syncAfterRoleChange($user, hadRole: true);
        $this->assertFalse(Employee::find($user->id)->is_active);

        $user->assignRole($role);
        $this->sync()->syncAfterRoleChange($user, hadRole: false);
        $employee = Employee::find($user->id);
        $this->assertTrue($employee->is_active);
        $this->assertSame(['Sita (HR)', 'EMP-7'], [$employee->first_name, $employee->staff_id]);
        $this->assertSame(1, Employee::count());

        // Users without the role are left alone.
        $other = User::query()->forceCreate(['name' => 'No Role', 'email' => 'none@example.test', 'password' => 'x']);
        $this->assertNull($this->sync()->syncAfterRoleChange($other, hadRole: false));
        $this->assertNull(Employee::find($other->id));
    }

    public function test_user_soft_delete_and_restore_follow_onto_employee(): void
    {
        $this->runHrMigrations();
        $user = User::query()->forceCreate(['name' => 'Hari Adhikari', 'email' => 'hari@example.test', 'password' => 'x']);
        $user->assignRole(Role::findByName('employee', 'sanctum'));
        $this->sync()->syncAfterRoleChange($user, hadRole: false);

        $user->delete();
        $this->assertFalse(Employee::find($user->id)->is_active);

        User::withTrashed()->find($user->id)->restore();
        $this->assertTrue(Employee::find($user->id)->is_active);
    }

    public function test_sync_command_backfills_and_deactivates(): void
    {
        $this->runHrMigrations();
        $role = Role::findByName('employee', 'sanctum');

        $needsRecord = User::query()->forceCreate(['name' => 'Puja Magar', 'email' => 'puja@example.test', 'password' => 'x']);
        $needsRecord->assignRole($role);
        $deleted = $this->makeEmployee('Gone', 'User');
        // Soft-delete directly in the table so the observer does not run (simulates data from before this change).
        DB::table('users')->where('id', $deleted->id)->update(['deleted_at' => now()]);

        $this->artisan('hr:sync-employees', ['--dry-run' => true])
            ->expectsOutputToContain('Dry run: 1 created, 1 deactivated.')
            ->assertSuccessful();
        $this->assertNull(Employee::find($needsRecord->id));

        $this->artisan('hr:sync-employees')
            ->expectsOutputToContain('Done: 1 created, 1 deactivated.')
            ->assertSuccessful();
        $this->assertSame('Puja', Employee::find($needsRecord->id)->first_name);
        $this->assertFalse(Employee::find($deleted->id)->is_active);

        $this->artisan('hr:sync-employees')->expectsOutputToContain('Done: 0 created, 0 deactivated.');
    }

    public function test_view_only_role_cannot_create_or_update_employees(): void
    {
        $this->runHrMigrations();
        $employee = $this->makeEmployee('Ram', 'Shrestha');

        $viewer = User::query()->forceCreate(['name' => 'V', 'email' => 'viewer@example.test', 'password' => 'x']);
        $role = Role::create(['name' => 'hr_viewer', 'guard_name' => 'sanctum']);
        $role->givePermissionTo('view employees');
        $viewer->assignRole($role);
        Sanctum::actingAs($viewer, ['*'], 'sanctum');

        $this->getJson('/api/hr/employees')->assertOk();
        $this->getJson("/api/hr/employees/{$employee->id}")->assertOk();
        $this->postJson('/api/hr/employees', ['account_email' => 'a@example.test', 'first_name' => 'A'])->assertForbidden();
        $this->putJson("/api/hr/employees/{$employee->id}", ['first_name' => 'B'])->assertForbidden();
        $this->getJson('/api/hr/employees/available-users')->assertForbidden();
    }

    public function test_leave_balances_are_unique_per_year_and_compute_remaining_days(): void
    {
        $this->runHrMigrations();
        $employee = $this->makeEmployee('Ram', 'Shrestha');
        $annual = LeaveType::create(['name' => 'Annual Leave', 'allocated_days' => 18]);
        $fy2082 = DB::table('fiscal_years')->insertGetId(['fiscal_year' => '2082-083']);
        $fy2083 = DB::table('fiscal_years')->insertGetId(['fiscal_year' => '2083-084']);

        $balance = EmployeeLeaveBalance::create([
            'employee_id' => $employee->id, 'leave_type_id' => $annual->id, 'fiscal_year_id' => $fy2083,
            'allocated_days' => 18, 'used_days' => 2.5,
        ]);
        $this->assertSame('15.5', $balance->remaining_days);
        $this->assertSame(['15.5'], $employee->leaveBalances()->get()->pluck('remaining_days')->all());

        // Another fiscal year is a separate balance...
        EmployeeLeaveBalance::create([
            'employee_id' => $employee->id, 'leave_type_id' => $annual->id, 'fiscal_year_id' => $fy2082, 'allocated_days' => 18,
        ]);

        // ...but the same employee, type and year cannot be duplicated.
        $this->expectException(QueryException::class);
        EmployeeLeaveBalance::create([
            'employee_id' => $employee->id, 'leave_type_id' => $annual->id, 'fiscal_year_id' => $fy2083, 'allocated_days' => 5,
        ]);
    }

    public function test_leaves_relations_overlap_scope_and_delete_rules(): void
    {
        $this->runHrMigrations();
        $employee = $this->makeEmployee('Sita', 'Gurung');
        $sick = LeaveType::create(['name' => 'Sick Leave', 'allocated_days' => 12]);
        $fy = DB::table('fiscal_years')->insertGetId(['fiscal_year' => '2083-084']);

        $leave = Leave::create([
            'employee_id' => $employee->id, 'leave_type_id' => $sick->id, 'fiscal_year_id' => $fy,
            'start_date' => '2026-12-01', 'end_date' => '2026-12-03', 'total_days' => 3, 'leave_reason' => 'Flu',
        ]);

        $this->assertSame(Leave::STATUS_PENDING, $leave->fresh()->status);
        $this->assertSame('Sick Leave', $employee->leaves()->first()->leaveType->name);
        $this->assertSame(1, Leave::overlapping('2026-12-03', '2026-12-10')->count());
        $this->assertSame(0, Leave::overlapping('2026-12-04', '2026-12-10')->count());
        $this->assertSame(1, Leave::status('pending')->count());

        // A leave type with history cannot be deleted.
        try {
            $sick->delete();
            $this->fail('Deleting a leave type that has leaves should be blocked.');
        } catch (QueryException) {
            $this->assertNotNull(LeaveType::find($sick->id));
        }

        // Removing the employee row removes their leaves and balances.
        EmployeeLeaveBalance::create(['employee_id' => $employee->id, 'leave_type_id' => $sick->id, 'fiscal_year_id' => $fy, 'allocated_days' => 12]);
        DB::table('employees')->where('id', $employee->id)->delete();
        $this->assertSame(0, Leave::count());
        $this->assertSame(0, EmployeeLeaveBalance::count());
    }

    public function test_promotions_belong_to_employee_and_cascade_on_delete(): void
    {
        $this->runHrMigrations();
        $employee = $this->makeEmployee('Hari', 'Thapa');

        $this->assertTrue(Schema::hasColumns('promotions', ['employee_id', 'promotion_title', 'description', 'promotion_date']));
        $this->assertFalse(Schema::hasColumn('promotions', 'company_id'));

        Promotion::create([
            'employee_id' => $employee->id, 'promotion_title' => 'Officer', 'promotion_date' => '2025-06-01',
        ]);
        $latest = Promotion::create([
            'employee_id' => $employee->id, 'promotion_title' => 'Senior Officer', 'promotion_date' => '2026-12-01',
        ]);

        $this->assertSame($employee->id, $latest->employee->id);
        $this->assertSame(['Senior Officer', 'Officer'], $employee->promotions()->pluck('promotion_title')->all());
        $this->assertSame('2026-12-01', $latest->fresh()->toArray()['promotion_date']);

        try {
            DB::table('promotions')->insert(['employee_id' => 999999, 'promotion_title' => 'X', 'promotion_date' => '2026-12-01']);
            $this->fail('A promotion must reference an existing employee.');
        } catch (QueryException) {
            $this->assertSame(2, DB::table('promotions')->count());
        }

        DB::table('employees')->where('id', $employee->id)->delete();
        $this->assertSame(0, DB::table('promotions')->count());
    }

    public function test_core_hr_records_link_to_employees_and_types(): void
    {
        $this->runHrMigrations();
        $ram = $this->makeEmployee('Ram', 'Shrestha');
        $sita = $this->makeEmployee('Sita', 'Gurung');
        $from = DB::table('hr_departments')->insertGetId(['name' => 'Claims']);
        $to = DB::table('hr_departments')->insertGetId(['name' => 'Underwriting']);
        $branch = DB::table('branches')->insertGetId(['branch_name_english' => 'Pokhara']);

        $bestStaff = AwardType::create(['name' => 'Best Staff']);
        $award = Award::create([
            'employee_id' => $ram->id, 'award_type_id' => $bestStaff->id, 'award_date' => '2026-12-01', 'gift' => 'Watch', 'cash' => 5000,
        ]);
        $transfer = Transfer::create([
            'employee_id' => $ram->id, 'from_hr_department_id' => $from, 'to_hr_department_id' => $to, 'to_branch_id' => $branch, 'transfer_date' => '2026-12-05',
        ]);
        Resignation::create(['employee_id' => $ram->id, 'notice_date' => '2026-12-01', 'resignation_date' => '2026-12-31']);
        $complaint = Complaint::create([
            'complaint_from' => $sita->id, 'complaint_against' => $ram->id, 'complaint_title' => 'Late reports', 'complaint_date' => '2026-12-02',
        ]);
        $verbal = WarningType::create(['name' => 'Verbal']);
        $warning = Warning::create([
            'employee_id' => $ram->id, 'warning_type_id' => $verbal->id, 'subject' => 'Attendance', 'warning_date' => '2026-12-03',
        ]);
        $misconduct = TerminationType::create(['name' => 'Misconduct']);
        Termination::create([
            'employee_id' => $ram->id, 'termination_type_id' => $misconduct->id, 'notice_date' => '2026-12-10', 'termination_date' => '2026-12-20',
        ]);

        $this->assertSame('5000.00', $award->fresh()->cash);
        $this->assertSame('Best Staff', $ram->awards()->first()->awardType->name);
        $this->assertSame(['Claims', 'Underwriting', 'Pokhara'], [$transfer->fromDepartment->name, $transfer->toDepartment->name, $transfer->toBranch->branch_name_english]);
        $this->assertSame('2026-12-31', $ram->resignations()->first()->toArray()['resignation_date']);
        $this->assertSame(Complaint::STATUS_UNSOLVED, $complaint->fresh()->status);
        $this->assertSame($ram->id, $sita->complaintsFiled()->first()->accused->id);
        $this->assertSame($sita->id, $ram->complaintsReceived()->first()->complainant->id);
        $this->assertSame(Warning::STATUS_UNSOLVED, $warning->fresh()->status);
        $this->assertSame('Verbal', $ram->warnings()->first()->warningType->name);
        $this->assertSame('Misconduct', $ram->terminations()->first()->terminationType->name);
        foreach (['company_id', 'department_id'] as $column) {
            $this->assertFalse(Schema::hasColumn('awards', $column));
        }

        // A type in use cannot be deleted.
        foreach ([$bestStaff, $verbal, $misconduct] as $type) {
            try {
                $type->delete();
                $this->fail(class_basename($type).' in use should not be deletable.');
            } catch (QueryException) {
                $this->assertNotNull($type->fresh());
            }
        }

        // Deleting a department keeps the transfer and clears the link.
        DB::table('hr_departments')->where('id', $from)->delete();
        $this->assertNull($transfer->fresh()->from_hr_department_id);

        // Removing an employee removes their records, including complaints they filed or received.
        DB::table('employees')->where('id', $ram->id)->delete();
        foreach (['awards', 'transfers', 'resignations', 'complaints', 'warnings', 'terminations'] as $table) {
            $this->assertSame(0, DB::table($table)->count(), "{$table} should be empty");
        }
    }

    public function test_hr_migrations_roll_back_cleanly(): void
    {
        $this->runHrMigrations();

        foreach (array_reverse(self::HR_MIGRATIONS) as $file) {
            $this->migration($file)->down();
        }

        foreach (['employees', 'hr_departments', 'designations', 'employee_statuses', 'office_shifts', 'leave_types', 'employee_leave_balances', 'leaves', 'holidays', 'promotions', 'award_types', 'warning_types', 'termination_types', 'awards', 'transfers', 'resignations', 'complaints', 'warnings', 'terminations'] as $table) {
            $this->assertFalse(Schema::hasTable($table), "{$table} should be dropped");
        }
        $this->assertSame(
            ['super_admin', 'admin', 'surveyor', 'client'],
            Role::query()->orderBy('id')->pluck('name')->all()
        );
        $this->assertSame(0, DB::table('permissions')->count());
        $this->assertSame(0, DB::table('role_assignable')->count());
    }
}
