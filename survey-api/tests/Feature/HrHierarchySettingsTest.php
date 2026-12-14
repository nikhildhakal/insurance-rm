<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\HierarchyAssignment;
use App\Models\HierarchyLevel;
use App\Models\HrDepartment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;

class HrHierarchySettingsTest extends HrTestCase
{
    private const HIERARCHY_MIGRATION = '2026_12_24_000001_create_employee_hierarchy_tables.php';

    private Employee $head;

    private HrDepartment $finance;

    protected function setUp(): void
    {
        parent::setUp();

        // Everything before the hierarchy migration, so a department head exists to be pre-filled.
        foreach (array_diff(self::HR_MIGRATIONS, [self::HIERARCHY_MIGRATION]) as $file) {
            $this->migration($file)->up();
        }

        $this->head = $this->makeEmployee('Sita', 'Karki');
        $this->finance = HrDepartment::create(['name' => 'Finance', 'department_head_id' => $this->head->id]);
        HrDepartment::create(['name' => 'Admin']); // no head: no assignment

        $this->migration(self::HIERARCHY_MIGRATION)->up();
    }

    public function test_migration_seeds_levels_and_prefills_department_incharges(): void
    {
        $this->assertSame(
            [
                ['CEO', 1, 'company'],
                ['DCEO', 2, 'company'],
                ['Department Incharge', 3, 'department'],
                ['Province Incharge', 4, 'province'],
                ['Branch Incharge', 5, 'branch'],
                ['Staff', 6, 'none'],
            ],
            HierarchyLevel::orderBy('rank')->get()->map(fn ($l) => [$l->name, $l->rank, $l->scope])->all(),
        );

        $assignment = HierarchyAssignment::sole();
        $this->assertSame('Department Incharge', $assignment->level->name);
        $this->assertSame($this->head->id, $assignment->employee_id);
        $this->assertSame($this->finance->id, $assignment->hr_department_id);
        $this->assertNull($assignment->province);
        $this->assertNull($assignment->branch_id);

        $this->assertTrue(Schema::hasColumn('employees', 'leave_approver_id'));
    }

    private function levelId(string $name): int
    {
        return HierarchyLevel::where('name', $name)->value('id');
    }

    public function test_hr_manages_levels_and_cannot_delete_used_or_staff_level(): void
    {
        $this->actingAsHrAdmin();

        $this->getJson('/api/hr/settings/hierarchy-levels')
            ->assertOk()
            ->assertJsonPath('0.name', 'CEO')
            ->assertJsonPath('2.assignments_count', 1);

        $this->postJson('/api/hr/settings/hierarchy-levels', ['name' => 'Regional Incharge', 'rank' => 7, 'scope' => 'province'])
            ->assertCreated()
            ->assertJsonPath('scope', 'province');
        $this->postJson('/api/hr/settings/hierarchy-levels', ['name' => 'Duplicate rank', 'rank' => 1, 'scope' => 'company'])
            ->assertUnprocessable()->assertJsonValidationErrors('rank');
        $this->postJson('/api/hr/settings/hierarchy-levels', ['name' => 'Bad', 'rank' => 8, 'scope' => 'region'])
            ->assertUnprocessable()->assertJsonValidationErrors('scope');

        $this->putJson('/api/hr/settings/hierarchy-levels/'.$this->levelId('Department Incharge'), [
            'name' => 'Department Incharge', 'rank' => 3, 'scope' => 'branch',
        ])->assertUnprocessable()->assertJsonPath('message', 'Scope cannot change while the level has incharges.');
        $this->putJson('/api/hr/settings/hierarchy-levels/'.$this->levelId('Department Incharge'), [
            'name' => 'Department Head', 'rank' => 3, 'scope' => 'department',
        ])->assertOk()->assertJsonPath('name', 'Department Head');

        $this->deleteJson('/api/hr/settings/hierarchy-levels/'.$this->levelId('Department Head'))->assertUnprocessable();
        $this->deleteJson('/api/hr/settings/hierarchy-levels/'.$this->levelId('Staff'))
            ->assertUnprocessable()->assertJsonPath('message', 'The Staff level cannot be deleted.');
        $this->deleteJson('/api/hr/settings/hierarchy-levels/'.$this->levelId('Regional Incharge'))->assertOk();
    }

    public function test_assignment_validation(): void
    {
        $this->actingAsHrAdmin();
        $ktm = DB::table('branches')->insertGetId(['branch_name_english' => 'KTM', 'type_of_branch' => 'Branch Office', 'province' => '3']);
        $a = $this->makeEmployee('Asha', 'Rai');
        $b = $this->makeEmployee('Bina', 'Tamang');
        $post = fn (array $body) => $this->postJson('/api/hr/hierarchy-assignments', $body);

        $post(['hierarchy_level_id' => $this->levelId('Branch Incharge'), 'employee_id' => $a->id, 'province' => '3'])
            ->assertUnprocessable()->assertJsonValidationErrors(['branch_id', 'province']);
        $post(['hierarchy_level_id' => $this->levelId('Staff'), 'employee_id' => $a->id])
            ->assertUnprocessable()->assertJsonValidationErrors('hierarchy_level_id');
        $post(['hierarchy_level_id' => $this->levelId('CEO'), 'employee_id' => $a->id, 'branch_id' => $ktm])
            ->assertUnprocessable()->assertJsonValidationErrors('branch_id');
        $post(['hierarchy_level_id' => $this->levelId('Province Incharge'), 'employee_id' => $a->id, 'province' => '9'])
            ->assertUnprocessable()->assertJsonValidationErrors('province');

        $post(['hierarchy_level_id' => $this->levelId('Province Incharge'), 'employee_id' => $a->id, 'province' => '3'])
            ->assertCreated()->assertJsonPath('area_label', 'Province: Bagmati');
        $created = $post(['hierarchy_level_id' => $this->levelId('Branch Incharge'), 'employee_id' => $a->id, 'branch_id' => $ktm])
            ->assertCreated()
            ->assertJsonPath('area_label', 'KTM')
            ->assertJsonPath('level.name', 'Branch Incharge')
            ->assertJsonPath('employee.full_name', 'Asha Rai');
        $this->assertStringContainsString('Asha Rai',
            $post(['hierarchy_level_id' => $this->levelId('Branch Incharge'), 'employee_id' => $b->id, 'branch_id' => $ktm])
                ->assertUnprocessable()->json('message'));

        $post(['hierarchy_level_id' => $this->levelId('CEO'), 'employee_id' => $a->id])
            ->assertCreated()->assertJsonPath('area_label', 'Whole company');
        $post(['hierarchy_level_id' => $this->levelId('CEO'), 'employee_id' => $b->id])->assertUnprocessable();

        // Update: hand the branch post to B; delete it.
        $id = $created->json('id');
        $this->putJson("/api/hr/hierarchy-assignments/{$id}", [
            'hierarchy_level_id' => $this->levelId('Branch Incharge'), 'employee_id' => $b->id, 'branch_id' => $ktm,
        ])->assertOk()->assertJsonPath('employee.full_name', 'Bina Tamang');

        $this->getJson('/api/hr/hierarchy-assignments')
            ->assertOk()
            ->assertJsonCount(4)
            ->assertJsonPath('0.level.name', 'CEO')
            ->assertJsonPath('1.area_label', 'Finance');

        $this->deleteJson("/api/hr/hierarchy-assignments/{$id}")->assertOk();
        $this->assertDatabaseMissing('hierarchy_assignments', ['id' => $id]);
    }

    public function test_employee_without_permission_gets_403(): void
    {
        $user = User::find($this->makeEmployee('Ram', 'Shrestha')->id);
        $user->assignRole(Role::findByName('employee', 'sanctum'));
        Sanctum::actingAs($user, ['*'], 'sanctum');

        $this->getJson('/api/hr/hierarchy-assignments')->assertForbidden();
        $this->getJson('/api/hr/settings/hierarchy-levels')->assertForbidden();
    }

    public function test_lookups_include_provinces_and_assignable_levels(): void
    {
        $this->actingAsHrAdmin();

        $this->getJson('/api/hr/lookups')
            ->assertOk()
            ->assertJsonPath('provinces.0', ['id' => '1', 'name' => 'Koshi'])
            ->assertJsonCount(7, 'provinces')
            ->assertJsonCount(5, 'hierarchy_levels') // Staff (scope none) is not assignable
            ->assertJsonPath('hierarchy_levels.4.name', 'Branch Incharge')
            ->assertJsonPath('hierarchy_levels.4.scope', 'branch');
    }

    public function test_assignment_rows_carry_ids_for_editing(): void
    {
        $this->actingAsHrAdmin();

        $this->getJson('/api/hr/hierarchy-assignments')
            ->assertOk()
            ->assertJsonPath('0.hierarchy_level_id', $this->levelId('Department Incharge'))
            ->assertJsonPath('0.employee_id', $this->head->id);
    }

    public function test_staff_level_scope_is_locked_and_unique(): void
    {
        $this->actingAsHrAdmin();
        $staff = $this->levelId('Staff');

        $this->putJson("/api/hr/settings/hierarchy-levels/{$staff}", ['name' => 'Staff', 'rank' => 6, 'scope' => 'company'])
            ->assertUnprocessable()->assertJsonPath('message', 'The Staff level\'s scope cannot change.');
        $this->putJson('/api/hr/settings/hierarchy-levels/'.$this->levelId('CEO'), ['name' => 'CEO', 'rank' => 1, 'scope' => 'none'])
            ->assertUnprocessable()->assertJsonPath('message', 'Only one level can have scope None (the Staff level).');
        $this->postJson('/api/hr/settings/hierarchy-levels', ['name' => 'Interns', 'rank' => 9, 'scope' => 'none'])
            ->assertUnprocessable()->assertJsonPath('message', 'Only one level can have scope None (the Staff level).');
    }

    public function test_staff_rank_above_posts_does_not_lift_post_less_employees(): void
    {
        $this->actingAsHrAdmin();
        // Move Staff to the top rank; post-less employees must still rank below every post.
        HierarchyLevel::where('name', 'CEO')->update(['rank' => 10]);
        $this->putJson('/api/hr/settings/hierarchy-levels/'.$this->levelId('Staff'), ['name' => 'Staff', 'rank' => 1, 'scope' => 'none'])
            ->assertOk();

        $staff = $this->makeEmployee('Hari', 'Thapa', ['hr_department_id' => $this->finance->id]);
        $resolved = (new \App\Services\Hr\LeaveApproverResolver)->approverFor($staff);

        $this->assertSame($this->head->id, $resolved?->employee->id); // Department Incharge (rank 3) still above
    }
}
