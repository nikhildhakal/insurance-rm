<?php

namespace App\Services\Hr;

use App\Models\Employee;
use App\Models\HierarchyAssignment;
use App\Models\HierarchyLevel;
use App\Models\Leave;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Finds who decides an employee's leave from the employee hierarchy.
 *
 *  1. The employee's leave_approver_id override, when that person can act.
 *  2. Otherwise the nearest incharge above the employee on their line:
 *       head-office line (branch is the Head Office, or no branch): Department Incharge -> DCEO -> CEO
 *       branch line (any other branch):                          Branch Incharge -> Province Incharge -> DCEO -> CEO
 *     Only active levels ranked above the employee's own rank are walked.
 *  3. Nobody found: null, and HR (approve leaves) decides.
 *
 * A candidate is skipped when they are the employee, inactive or deleted, or on approved
 * leave today. Resolution is live, so vacancies and absences move the decision up.
 *
 * Bound as a scoped singleton: posts and today's absences are loaded once per request.
 */
class LeaveApproverResolver
{
    public const HEAD_OFFICE = 'Head Office';

    private const HEAD_OFFICE_LINE = [HierarchyLevel::SCOPE_DEPARTMENT, HierarchyLevel::SCOPE_COMPANY];

    private const BRANCH_LINE = [HierarchyLevel::SCOPE_BRANCH, HierarchyLevel::SCOPE_PROVINCE, HierarchyLevel::SCOPE_COMPANY];

    /** @var Collection<int, HierarchyLevel>|null active levels, top first */
    private ?Collection $levels = null;

    /** @var Collection<int, HierarchyAssignment>|null posts of active levels, with their employee */
    private ?Collection $assignments = null;

    /** @var array<string, array<int, true>> date => employee ids on approved leave */
    private array $onLeave = [];

    /** @var array<int, Employee|null> override approvers by id */
    private array $people = [];

    /** @var array<string, ResolvedApprover|null> results keyed by everything that decides them */
    private array $resolved = [];

    public function approverFor(Employee $employee, ?CarbonImmutable $today = null): ?ResolvedApprover
    {
        $today ??= CarbonImmutable::today();
        // A leave list resolves each row several times (approver column, can.*): compute once per request.
        $key = implode('|', [$employee->id, $employee->leave_approver_id, $employee->branch_id, $employee->hr_department_id, $today->toDateString()]);
        if (array_key_exists($key, $this->resolved)) {
            return $this->resolved[$key];
        }

        return $this->resolved[$key] = $this->resolve($employee, $today);
    }

    private function resolve(Employee $employee, CarbonImmutable $today): ?ResolvedApprover
    {
        $employee->loadMissing('branch');

        if ($employee->leave_approver_id) {
            $id = (int) $employee->leave_approver_id;
            $override = array_key_exists($id, $this->people) ? $this->people[$id] : ($this->people[$id] = Employee::find($id));
            if ($this->canAct($override, $employee, $today)) {
                return new ResolvedApprover($override, ResolvedApprover::VIA_OVERRIDE);
            }
        }

        $branch = $employee->branch;
        $line = $branch === null || $branch->type_of_branch === self::HEAD_OFFICE ? self::HEAD_OFFICE_LINE : self::BRANCH_LINE;
        $rank = $this->rankOf($employee);

        $levels = $this->levels()
            ->filter(fn (HierarchyLevel $level) => in_array($level->scope, $line, true) && $level->rank < $rank)
            ->sortByDesc('rank');

        foreach ($levels as $level) {
            $area = match ($level->scope) {
                HierarchyLevel::SCOPE_BRANCH => ['branch_id', $employee->branch_id],
                HierarchyLevel::SCOPE_PROVINCE => ['province', $branch?->province],
                HierarchyLevel::SCOPE_DEPARTMENT => ['hr_department_id', $employee->hr_department_id],
                default => null,
            };
            if ($area !== null && ($area[1] === null || $area[1] === '')) {
                continue;
            }

            $candidates = $this->assignments()->where('hierarchy_level_id', $level->id)
                ->filter(fn (HierarchyAssignment $a) => $area === null || (string) $a->{$area[0]} === (string) $area[1]);

            foreach ($candidates as $assignment) {
                if ($this->canAct($assignment->employee, $employee, $today)) {
                    return new ResolvedApprover($assignment->employee, $level->name);
                }
            }
        }

        return null;
    }

    /** The smallest rank among the employee's posts on active levels; Staff's rank without one. */
    public function rankOf(Employee $employee): int
    {
        $ranks = $this->assignments()
            ->where('employee_id', $employee->id)
            ->map(fn (HierarchyAssignment $a) => $this->levels()->firstWhere('id', $a->hierarchy_level_id)->rank);

        return $ranks->min() ?? $this->defaultRank();
    }

    public function isApproverFor(User $user, Employee $employee): bool
    {
        return $this->approverFor($employee)?->employee->id === $user->id;
    }

    /**
     * Employees whose leave the user currently decides.
     *
     * @return int[]
     */
    public function employeeIdsAwaiting(User $user): array
    {
        $posts = $this->assignments()->where('employee_id', $user->id);
        $byScope = fn (string $scope, string $column) => $posts
            ->filter(fn (HierarchyAssignment $a) => $this->levels()->firstWhere('id', $a->hierarchy_level_id)->scope === $scope)
            ->pluck($column)->all();

        $companyWide = $byScope(HierarchyLevel::SCOPE_COMPANY, 'id') !== [];
        $branches = $byScope(HierarchyLevel::SCOPE_BRANCH, 'branch_id');
        $provinces = $byScope(HierarchyLevel::SCOPE_PROVINCE, 'province');
        $departments = $byScope(HierarchyLevel::SCOPE_DEPARTMENT, 'hr_department_id');

        $candidates = Employee::query()
            ->with('branch')
            ->where('is_active', true)
            ->whereKeyNot($user->id)
            ->unless($companyWide, fn ($q) => $q->where(function ($w) use ($user, $branches, $provinces, $departments) {
                $w->where('leave_approver_id', $user->id)
                    ->orWhereIn('branch_id', $branches)
                    ->orWhereIn('hr_department_id', $departments)
                    ->orWhereHas('branch', fn ($b) => $b->whereIn('province', $provinces));
            }))
            ->get();

        return $candidates
            ->filter(fn (Employee $employee) => $this->approverFor($employee)?->employee->id === $user->id)
            ->pluck('id')
            ->values()
            ->all();
    }

    /** Holds a post on an active level, or is someone's approver override. */
    public function isLeaveApprover(User $user): bool
    {
        return $this->assignments()->contains('employee_id', $user->id)
            || Employee::where('leave_approver_id', $user->id)->exists();
    }

    private function canAct(?Employee $candidate, Employee $employee, CarbonImmutable $today): bool
    {
        return $candidate !== null
            && $candidate->is_active
            && $candidate->id !== $employee->id
            && ! isset($this->onLeave($today)[$candidate->id]);
    }

    /** @return array<int, true> */
    private function onLeave(CarbonImmutable $today): array
    {
        $date = $today->toDateString();

        return $this->onLeave[$date] ??= Leave::query()
            ->where('status', Leave::STATUS_APPROVED)
            ->overlapping($date, $date)
            ->pluck('employee_id')
            ->mapWithKeys(fn ($id) => [(int) $id => true])
            ->all();
    }

    private function levels(): Collection
    {
        return $this->levels ??= HierarchyLevel::query()->active()->orderBy('rank')->get();
    }

    private function assignments(): Collection
    {
        // Employee is soft-deletable: deleted incharges come back as null and are skipped by canAct().
        return $this->assignments ??= HierarchyAssignment::query()
            ->with('employee')
            ->whereIn('hierarchy_level_id', $this->levels()->pluck('id'))
            ->orderBy('id')
            ->get();
    }

    /**
     * Rank of an employee without a post: Staff's rank, but always below every assignable
     * level, so a mis-ranked Staff level cannot lift staff above the incharges.
     */
    private function defaultRank(): int
    {
        $belowPosts = ($this->levels()->where('scope', '!=', HierarchyLevel::SCOPE_NONE)->max('rank') ?? 0) + 1;

        return max($belowPosts, $this->levels()->firstWhere('scope', HierarchyLevel::SCOPE_NONE)?->rank ?? 0);
    }
}
