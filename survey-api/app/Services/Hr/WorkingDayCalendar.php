<?php

namespace App\Services\Hr;

use App\Exceptions\LeaveRuleException;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\OfficeShift;
use Carbon\CarbonImmutable;

/**
 * Which dates an employee does not work: weekly offs from their office shift
 * (a day with no in/out time) and published holidays for their branch.
 */
class WorkingDayCalendar
{
    /**
     * Non-working dates in the range, keyed by YYYY-MM-DD, with the reason.
     *
     * @return array<string, string>
     */
    public function nonWorkingDays(Employee $employee, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $shift = $this->shiftFor($employee);

        $holidays = Holiday::query()
            ->published()
            ->forBranch($employee->branch_id)
            ->overlapping($start->toDateString(), $end->toDateString())
            ->orderBy('start_date')
            ->get(['name', 'start_date', 'end_date']);

        $off = [];
        for ($date = $start; $date->lte($end); $date = $date->addDay()) {
            $holiday = $holidays->first(fn (Holiday $h) => $h->start_date->lte($date) && $h->end_date->gte($date));

            if ($holiday) {
                $off[$date->toDateString()] = "Holiday: {$holiday->name}";
            } elseif (! $this->worksOn($shift, $date)) {
                $off[$date->toDateString()] = 'Weekly off';
            }
        }

        return $off;
    }

    /** Leave needs an office shift, otherwise working days are unknown. */
    public function shiftFor(Employee $employee): OfficeShift
    {
        $shift = $employee->officeShift;

        if (! $shift) {
            throw new LeaveRuleException(sprintf(
                '%s has no office shift. Ask HR to assign one before requesting leave.',
                $employee->full_name ?: 'This employee',
            ));
        }

        return $shift;
    }

    private function worksOn(OfficeShift $shift, CarbonImmutable $date): bool
    {
        $day = strtolower($date->englishDayOfWeek);

        return $shift->{"{$day}_in"} !== null || $shift->{"{$day}_out"} !== null;
    }
}
