<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\HierarchyAssignment;
use App\Models\HierarchyLevel;
use App\Models\HrDepartment;
use App\Models\Leave;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\Hr\LeaveApproverResolver;
use Illuminate\Support\Facades\DB;

class HrHierarchyResolverTest extends HrTestCase
{
    private LeaveApproverResolver $resolver;

    private int $ktm;

    /** @var array<string, Employee> */
    private array $e = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->runHrMigrations();

        $branch = fn (string $name, string $type, ?string $province) => DB::table('branches')->insertGetId([
            'branch_name_english' => $name, 'type_of_branch' => $type, 'province' => $province,
        ]);
        $ho = $branch('HO', 'Head Office', '3');
        $this->ktm = $branch('KTM', 'Branch Office', '3');
        $brt = $branch('BRT', 'Branch Office', '1');
        $noProv = $branch('NOPROV', 'Branch Office', null);
        $finance = HrDepartment::create(['name' => 'Finance'])->id;

        foreach ([
            'ceo' => [$ho, null], 'dceo' => [$ho, null], 'finHead' => [$ho, $finance],
            'p3Head' => [$this->ktm, null], 'ktmHead' => [$this->ktm, null],
            'hoStaff' => [$ho, $finance], 'ktmStaff' => [$this->ktm, $finance],
            'brtStaff' => [$brt, null], 'noProvStaff' => [$noProv, null],
        ] as $key => [$branchId, $departmentId]) {
            $this->e[$key] = $this->makeEmployee($key, 'X', ['branch_id' => $branchId, 'hr_department_id' => $departmentId]);
        }

        $this->assign('CEO', 'ceo');
        $this->assign('DCEO', 'dceo');
        $this->assign('Department Incharge', 'finHead', ['hr_department_id' => $finance]);
        $this->assign('Province Incharge', 'p3Head', ['province' => '3']);
        $this->assign('Branch Incharge', 'ktmHead', ['branch_id' => $this->ktm]);

        $this->resolver = app(LeaveApproverResolver::class);
    }

    private function level(string $name): int
    {
        return HierarchyLevel::where('name', $name)->value('id');
    }

    private function assign(string $level, string $who, array $area = []): void
    {
        HierarchyAssignment::create(['hierarchy_level_id' => $this->level($level), 'employee_id' => $this->e[$who]->id] + $area);
    }

    /** [approver key, via] for an employee, or null. A fresh resolver each time (it memoises levels). */
    private function via(string $who): ?array
    {
        $resolved = (new LeaveApproverResolver)->approverFor($this->e[$who]->fresh());
        if (! $resolved) {
            return null;
        }

        return [array_search($resolved->employee->id, array_map(fn ($x) => $x->id, $this->e), true), $resolved->via];
    }

    public function test_branch_line_walks_branch_then_province_then_company(): void
    {
        $this->assertSame(['ktmHead', 'Branch Incharge'], $this->via('ktmStaff'));
        $this->assertSame(['p3Head', 'Province Incharge'], $this->via('ktmHead'));
        $this->assertSame(['dceo', 'DCEO'], $this->via('p3Head'));
        $this->assertSame(['dceo', 'DCEO'], $this->via('brtStaff')); // no BRT or province-1 incharge
    }

    public function test_head_office_line_walks_department_then_company(): void
    {
        $this->assertSame(['finHead', 'Department Incharge'], $this->via('hoStaff'));
        $this->assertSame(['dceo', 'DCEO'], $this->via('finHead'));
        $this->assertSame(['ceo', 'CEO'], $this->via('dceo'));
        $this->assertNull($this->via('ceo'));
    }

    public function test_branch_line_ignores_department_incharge(): void
    {
        // ktmStaff is in Finance, but the branch line never consults department posts.
        HierarchyAssignment::where('branch_id', $this->ktm)->delete();
        HierarchyAssignment::where('province', '3')->delete();

        $this->assertSame(['dceo', 'DCEO'], $this->via('ktmStaff'));
    }

    public function test_employee_without_branch_follows_head_office_line(): void
    {
        $this->e['ktmStaff']->update(['branch_id' => null]);

        $this->assertSame(['finHead', 'Department Incharge'], $this->via('ktmStaff'));
    }

    public function test_missing_province_skips_province_level(): void
    {
        $this->assertSame(['dceo', 'DCEO'], $this->via('noProvStaff'));
    }

    public function test_skips_inactive_people_people_on_leave_and_inactive_levels(): void
    {
        $this->e['ktmHead']->update(['is_active' => false]);
        $this->assertSame(['p3Head', 'Province Incharge'], $this->via('ktmStaff'));

        $type = LeaveType::create(['name' => 'Annual Leave', 'allocated_days' => 10]);
        Leave::create([
            'employee_id' => $this->e['p3Head']->id, 'leave_type_id' => $type->id,
            'start_date' => now()->subDay()->toDateString(), 'end_date' => now()->addDay()->toDateString(),
            'total_days' => 3, 'status' => Leave::STATUS_APPROVED,
        ]);
        $this->assertSame(['dceo', 'DCEO'], $this->via('ktmStaff'));

        HierarchyLevel::where('name', 'DCEO')->update(['is_active' => false]);
        $this->assertSame(['ceo', 'CEO'], $this->via('ktmStaff'));

        $this->e['ceo']->delete(); // soft-deleted
        $this->assertNull($this->via('ktmStaff'));
    }

    public function test_pending_leave_does_not_skip_the_approver(): void
    {
        $type = LeaveType::create(['name' => 'Annual Leave', 'allocated_days' => 10]);
        Leave::create([
            'employee_id' => $this->e['ktmHead']->id, 'leave_type_id' => $type->id,
            'start_date' => now()->toDateString(), 'end_date' => now()->toDateString(),
            'total_days' => 1, 'status' => Leave::STATUS_PENDING,
        ]);

        $this->assertSame(['ktmHead', 'Branch Incharge'], $this->via('ktmStaff'));
    }

    public function test_highest_post_sets_rank(): void
    {
        // Also Province Incharge of province 1: rank 4, so only company levels remain above on the branch line.
        $this->assign('Province Incharge', 'ktmHead', ['province' => '1']);

        $this->assertSame(4, $this->resolver->rankOf($this->e['ktmHead']));
        $this->assertSame(6, $this->resolver->rankOf($this->e['ktmStaff']));
        $this->assertSame(['dceo', 'DCEO'], $this->via('ktmHead'));
    }

    public function test_override_wins_unless_unusable(): void
    {
        $this->e['ktmStaff']->update(['leave_approver_id' => $this->e['finHead']->id]);
        $this->assertSame(['finHead', 'Approver override'], $this->via('ktmStaff'));

        $this->e['finHead']->update(['is_active' => false]);
        $this->assertSame(['ktmHead', 'Branch Incharge'], $this->via('ktmStaff'));
    }

    public function test_awaiting_and_is_leave_approver(): void
    {
        $user = fn (string $who) => User::find($this->e[$who]->id);
        $ids = fn (string ...$who) => array_map(fn ($k) => $this->e[$k]->id, $who);

        $this->assertEqualsCanonicalizing($ids('ktmStaff'), $this->resolver->employeeIdsAwaiting($user('ktmHead')));
        $this->assertEqualsCanonicalizing($ids('ktmHead'), $this->resolver->employeeIdsAwaiting($user('p3Head')));
        $this->assertEqualsCanonicalizing(
            $ids('brtStaff', 'noProvStaff', 'p3Head', 'finHead'),
            $this->resolver->employeeIdsAwaiting($user('dceo')),
        );
        $this->assertSame([], $this->resolver->employeeIdsAwaiting($user('ktmStaff')));

        $this->assertTrue($this->resolver->isApproverFor($user('ktmHead'), $this->e['ktmStaff']));
        $this->assertFalse($this->resolver->isApproverFor($user('ktmHead'), $this->e['brtStaff']));

        $this->assertTrue($this->resolver->isLeaveApprover($user('ktmHead')));
        $this->assertFalse($this->resolver->isLeaveApprover($user('ktmStaff')));
        $this->e['brtStaff']->update(['leave_approver_id' => $this->e['ktmStaff']->id]);
        $this->assertTrue($this->resolver->isLeaveApprover($user('ktmStaff')));
        $this->assertEqualsCanonicalizing($ids('brtStaff'), $this->resolver->employeeIdsAwaiting($user('ktmStaff')));
    }
}
