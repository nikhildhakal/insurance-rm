<?php

namespace App\Policies;

use App\Models\Leave;
use App\Models\User;
use App\Services\Hr\LeaveApproverResolver;

/**
 * employees.id equals users.id, so "own leave" is leave.employee_id === user.id.
 *
 * A leave is decided by the employee's resolved hierarchy approver (LeaveApproverResolver),
 * or by HR ("approve leaves"), who can always step in.
 *
 * Note: AppServiceProvider's Gate::before lets super_admin pass every check here;
 * LeaveService still refuses anyone deciding their own leave.
 */
class LeavePolicy
{
    public function __construct(private LeaveApproverResolver $approvers) {}

    public function viewAny(User $user): bool
    {
        return $user->can('view leaves') || $user->can('request leave') || $this->approvers->isLeaveApprover($user);
    }

    public function view(User $user, Leave $leave): bool
    {
        return $user->can('view leaves') || $this->isOwn($user, $leave) || $this->isApprover($user, $leave);
    }

    public function approve(User $user, Leave $leave): bool
    {
        return ! $this->isOwn($user, $leave)
            && ($user->can('approve leaves') || $this->isApprover($user, $leave));
    }

    public function reject(User $user, Leave $leave): bool
    {
        return $this->approve($user, $leave);
    }

    /** Pending: the employee, HR or their approver. Approved: an approver other than the employee. */
    public function cancel(User $user, Leave $leave): bool
    {
        if ($leave->status === Leave::STATUS_APPROVED) {
            return $this->approve($user, $leave);
        }

        return $this->isOwn($user, $leave) || $user->can('manage leaves') || $user->can('approve leaves')
            || $this->isApprover($user, $leave);
    }

    private function isOwn(User $user, Leave $leave): bool
    {
        return (int) $leave->employee_id === (int) $user->id;
    }

    private function isApprover(User $user, Leave $leave): bool
    {
        return $leave->employee !== null && $this->approvers->isApproverFor($user, $leave->employee);
    }
}
