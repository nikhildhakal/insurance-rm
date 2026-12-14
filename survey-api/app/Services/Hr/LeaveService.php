<?php

namespace App\Services\Hr;

use App\Exceptions\LeaveRuleException;
use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use App\Models\FiscalYear;
use App\Models\Leave;
use App\Models\LeaveType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Leave request and single-step approval.
 *
 *  request  -> pending (working days counted, overlap and balance checked)
 *  approve  -> approved (days added to the fiscal-year balance's used_days)
 *  reject   -> rejected
 *  cancel   -> cancelled (an approved leave gives its days back)
 *
 * Leave types with allocated_days = null are untracked (e.g. unpaid leave):
 * no balance is checked or kept for them.
 */
class LeaveService
{
    public function __construct(private WorkingDayCalendar $calendar) {}

    /**
     * Days a leave uses, and the dates in the range that were not counted.
     *
     * Working days only (office-shift days minus published holidays), unless the
     * leave type counts every calendar day. A half-day is 0.5 on one working date.
     * The employee must have an office shift.
     *
     * @return array{days: float, excluded: array<string, string>}
     */
    public function countDays(Employee $employee, LeaveType $type, CarbonImmutable $start, CarbonImmutable $end, ?string $halfDay): array
    {
        if ($end->lt($start)) {
            throw new LeaveRuleException('The end date must be on or after the start date.');
        }

        if ($halfDay !== null && ! $start->isSameDay($end)) {
            throw new LeaveRuleException('A half-day leave must start and end on the same date.');
        }

        $this->calendar->shiftFor($employee);

        $excluded = $type->counts_non_working_days ? [] : $this->calendar->nonWorkingDays($employee, $start, $end);
        $calendarDays = (int) $start->diffInDays($end) + 1;
        $days = $halfDay !== null ? 0.5 : (float) ($calendarDays - count($excluded));

        if (count($excluded) === $calendarDays) {
            throw new LeaveRuleException($halfDay !== null || $calendarDays === 1
                ? sprintf('%s is not a working day (%s).', $start->toDateString(), $excluded[$start->toDateString()])
                : sprintf('There are no working days from %s to %s.', $start->toDateString(), $end->toDateString()));
        }

        return ['days' => $days, 'excluded' => $excluded];
    }

    /**
     * @param  array{leave_type_id:int, start_date:string, end_date:string, half_day?:?string, leave_reason?:?string}  $data
     */
    public function request(Employee $employee, array $data, User $requester): Leave
    {
        if (! $employee->is_active) {
            throw new LeaveRuleException('Leave cannot be requested for an inactive employee.');
        }

        $type = LeaveType::findOrFail($data['leave_type_id']);
        if (! $type->is_active) {
            throw new LeaveRuleException("The leave type \"{$type->name}\" is no longer in use.");
        }

        $start = CarbonImmutable::parse($data['start_date'])->startOfDay();
        $end = CarbonImmutable::parse($data['end_date'])->startOfDay();
        $halfDay = $data['half_day'] ?? null;
        $days = $this->countDays($employee->loadMissing('officeShift'), $type, $start, $end, $halfDay)['days'];
        $fiscalYear = $this->fiscalYearFor($start, $end);

        return DB::transaction(function () use ($employee, $type, $start, $end, $halfDay, $days, $fiscalYear, $data, $requester) {
            // Serialise requests per employee so two parallel requests cannot both pass the checks.
            Employee::whereKey($employee->id)->lockForUpdate()->first();

            $this->assertNoOverlap($employee->id, $start, $end, $halfDay);

            if ($this->isTracked($type)) {
                $available = $this->allocatedDays($employee->id, $type, $fiscalYear->id)
                    - $this->usedDays($employee->id, $type->id, $fiscalYear->id)
                    - $this->pendingDays($employee->id, $type->id, $fiscalYear->id);

                if ($days > $available) {
                    throw new LeaveRuleException(sprintf(
                        'Not enough %s: %s day(s) requested, %s available in %s (pending requests included).',
                        $type->name, $this->fmt($days), $this->fmt(max(0, $available)), $fiscalYear->fiscal_year,
                    ));
                }
            }

            return Leave::create([
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'fiscal_year_id' => $fiscalYear->id,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'half_day' => $halfDay,
                'total_days' => $days,
                'leave_reason' => $data['leave_reason'] ?? null,
                'status' => Leave::STATUS_PENDING,
                'requested_by' => $requester->id,
            ]);
        });
    }

    public function approve(Leave $leave, User $approver, ?string $remarks = null): Leave
    {
        $this->assertNotOwn($leave, $approver, 'approve');

        return DB::transaction(function () use ($leave, $approver, $remarks) {
            $leave = Leave::whereKey($leave->id)->lockForUpdate()->firstOrFail();
            $this->assertStatus($leave, Leave::STATUS_PENDING, 'approved');

            $type = $leave->leaveType;
            if ($this->isTracked($type)) {
                $balance = $this->lockedBalance($leave->employee_id, $type, $leave->fiscal_year_id);
                $remaining = (float) $balance->allocated_days - (float) $balance->used_days;

                if ((float) $leave->total_days > $remaining) {
                    throw new LeaveRuleException(sprintf(
                        'Cannot approve: %s day(s) requested but only %s %s day(s) remain.',
                        $this->fmt((float) $leave->total_days), $this->fmt(max(0, $remaining)), $type->name,
                    ));
                }

                $balance->increment('used_days', (float) $leave->total_days);
            }

            $leave->update([
                'status' => Leave::STATUS_APPROVED,
                'remarks' => $remarks ?? $leave->remarks,
                'decided_by' => $approver->id,
                'decided_at' => now(),
            ]);

            return $leave;
        });
    }

    public function reject(Leave $leave, User $approver, string $remarks): Leave
    {
        $this->assertNotOwn($leave, $approver, 'reject');

        return DB::transaction(function () use ($leave, $approver, $remarks) {
            $leave = Leave::whereKey($leave->id)->lockForUpdate()->firstOrFail();
            $this->assertStatus($leave, Leave::STATUS_PENDING, 'rejected');

            $leave->update([
                'status' => Leave::STATUS_REJECTED,
                'remarks' => $remarks,
                'decided_by' => $approver->id,
                'decided_at' => now(),
            ]);

            return $leave;
        });
    }

    /**
     * Pending leave: withdrawn. Approved leave: cancelled and its days returned to the balance.
     * Who may cancel which is decided by LeavePolicy.
     */
    public function cancel(Leave $leave, User $actor, ?string $remarks = null): Leave
    {
        return DB::transaction(function () use ($leave, $actor, $remarks) {
            $leave = Leave::whereKey($leave->id)->lockForUpdate()->firstOrFail();

            if (! in_array($leave->status, Leave::ACTIVE_STATUSES, true)) {
                throw new LeaveRuleException("A {$leave->status} leave cannot be cancelled.");
            }

            if ($leave->status === Leave::STATUS_APPROVED) {
                $this->assertNotOwn($leave, $actor, 'cancel an approved');

                if ($this->isTracked($leave->leaveType)) {
                    $balance = $this->lockedBalance($leave->employee_id, $leave->leaveType, $leave->fiscal_year_id);
                    $balance->decrement('used_days', min((float) $leave->total_days, (float) $balance->used_days));
                }
            }

            $leave->update([
                'status' => Leave::STATUS_CANCELLED,
                'remarks' => $remarks ?? $leave->remarks,
                'decided_by' => $actor->id,
                'decided_at' => now(),
            ]);

            return $leave;
        });
    }

    /**
     * Per leave type for one employee and fiscal year: allocated, used, pending and remaining days.
     */
    public function summary(int $employeeId, FiscalYear $fiscalYear): array
    {
        return LeaveType::query()->active()->orderBy('name')->get()->map(function (LeaveType $type) use ($employeeId, $fiscalYear) {
            $tracked = $this->isTracked($type);
            $allocated = $tracked ? $this->allocatedDays($employeeId, $type, $fiscalYear->id) : null;
            $used = $this->usedDays($employeeId, $type->id, $fiscalYear->id);
            $pending = $this->pendingDays($employeeId, $type->id, $fiscalYear->id);

            return [
                'leave_type_id' => $type->id,
                'leave_type' => $type->name,
                'tracked' => $tracked,
                'allocated_days' => $allocated,
                'used_days' => $used,
                'pending_days' => $pending,
                'remaining_days' => $tracked ? $allocated - $used : null,
            ];
        })->all();
    }

    public function fiscalYearFor(CarbonImmutable $start, CarbonImmutable $end): FiscalYear
    {
        $fiscalYear = FiscalYear::query()
            ->whereDate('start_date', '<=', $start)
            ->whereDate('end_date', '>=', $start)
            ->first();

        if (! $fiscalYear) {
            throw new LeaveRuleException("No fiscal year is set up for {$start->toDateString()}.");
        }

        if ($end->gt(CarbonImmutable::parse($fiscalYear->end_date))) {
            throw new LeaveRuleException(
                "The leave crosses the end of fiscal year {$fiscalYear->fiscal_year}. Please split it into two requests."
            );
        }

        return $fiscalYear;
    }

    private function isTracked(LeaveType $type): bool
    {
        return $type->allocated_days !== null;
    }

    /** Allocated days: the employee's balance row if HR set one, otherwise the leave type default. */
    private function allocatedDays(int $employeeId, LeaveType $type, int $fiscalYearId): float
    {
        $balance = EmployeeLeaveBalance::query()
            ->where(['employee_id' => $employeeId, 'leave_type_id' => $type->id, 'fiscal_year_id' => $fiscalYearId])
            ->value('allocated_days');

        return (float) ($balance ?? $type->allocated_days);
    }

    private function usedDays(int $employeeId, int $typeId, int $fiscalYearId): float
    {
        return (float) EmployeeLeaveBalance::query()
            ->where(['employee_id' => $employeeId, 'leave_type_id' => $typeId, 'fiscal_year_id' => $fiscalYearId])
            ->value('used_days');
    }

    private function pendingDays(int $employeeId, int $typeId, int $fiscalYearId): float
    {
        return (float) Leave::query()
            ->where(['employee_id' => $employeeId, 'leave_type_id' => $typeId, 'fiscal_year_id' => $fiscalYearId])
            ->where('status', Leave::STATUS_PENDING)
            ->sum('total_days');
    }

    /** The balance row, created from the leave type default on first use, locked for update. */
    private function lockedBalance(int $employeeId, LeaveType $type, int $fiscalYearId): EmployeeLeaveBalance
    {
        $keys = ['employee_id' => $employeeId, 'leave_type_id' => $type->id, 'fiscal_year_id' => $fiscalYearId];
        EmployeeLeaveBalance::firstOrCreate($keys, ['allocated_days' => $type->allocated_days ?? 0, 'used_days' => 0]);

        return EmployeeLeaveBalance::where($keys)->lockForUpdate()->firstOrFail();
    }

    /**
     * Pending or approved leave on any of the same dates blocks a new request,
     * except two half-days on the same date in different halves.
     */
    private function assertNoOverlap(int $employeeId, CarbonImmutable $start, CarbonImmutable $end, ?string $halfDay): void
    {
        $clashes = Leave::query()
            ->where('employee_id', $employeeId)
            ->whereIn('status', Leave::ACTIVE_STATUSES)
            ->overlapping($start->toDateString(), $end->toDateString())
            ->get(['id', 'start_date', 'end_date', 'half_day']);

        $conflict = $clashes->first(fn (Leave $other) => ! (
            $halfDay !== null
            && $other->half_day !== null
            && $other->half_day !== $halfDay
            && $other->start_date->isSameDay($start)
        ));

        if ($conflict) {
            throw new LeaveRuleException(sprintf(
                'This overlaps another leave from %s to %s.',
                $conflict->start_date->toDateString(), $conflict->end_date->toDateString(),
            ));
        }
    }

    /** Nobody decides their own leave (employees.id is the user id). Applies to super admins too. */
    private function assertNotOwn(Leave $leave, User $user, string $action): void
    {
        if ((int) $leave->employee_id === (int) $user->id) {
            throw new LeaveRuleException("You cannot {$action} your own leave request.");
        }
    }

    private function assertStatus(Leave $leave, string $expected, string $target): void
    {
        if ($leave->status !== $expected) {
            throw new LeaveRuleException("Only {$expected} leave can be {$target}; this one is {$leave->status}.");
        }
    }

    private function fmt(float $days): string
    {
        return rtrim(rtrim(number_format($days, 1, '.', ''), '0'), '.');
    }
}
