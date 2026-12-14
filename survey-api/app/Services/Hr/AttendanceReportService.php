<?php

namespace App\Services\Hr;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Leave;
use App\Models\OfficeShift;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Attendance reports for HR: which employees are in scope, and each
 * employee's day status over a date range.
 *
 * Day status codes, first match wins:
 *   P present (has a check-in) · L approved leave · H published holiday ·
 *   O weekly off (no shift time that weekday) · A absent ·
 *   '-' not employed that day · '' future date
 */
class AttendanceReportService
{
    public const PRESENT = 'P';

    public const LEAVE = 'L';

    public const HOLIDAY = 'H';

    public const OFF_DAY = 'O';

    public const ABSENT = 'A';

    public const NOT_EMPLOYED = '-';

    public function __construct(private AttendanceService $attendance) {}

    /** Employees matching the report filters (branch, department, employee). */
    public function employees(array $filters): Collection
    {
        return Employee::query()
            ->with(['officeShift', 'branch:id,branch_name_english', 'department:id,name'])
            ->when($filters['employee_id'] ?? null, fn ($q, $id) => $q->whereKey($id))
            ->when($filters['branch_id'] ?? null, fn ($q, $id) => $q->where('branch_id', $id))
            ->when($filters['hr_department_id'] ?? null, fn ($q, $id) => $q->where('hr_department_id', $id))
            ->orderBy('first_name')->orderBy('last_name')
            ->get();
    }

    /**
     * Status code per employee per date.
     *
     * @return array<int, array<string, string>> [employee_id => [Y-m-d => code]]
     */
    public function dayStatuses(Collection $employees, CarbonImmutable $start, CarbonImmutable $end): array
    {
        if ($employees->isEmpty()) {
            return [];
        }

        $ids = $employees->modelKeys();
        $from = $start->toDateString();
        $to = $end->toDateString();
        $today = $this->attendance->now()->toDateString();
        $defaultShift = OfficeShift::query()->where('is_default', true)->first();

        $presentDates = Attendance::query()
            ->whereIn('employee_id', $ids)
            ->whereBetween('attendance_date', [$from, $to])
            ->get(['employee_id', 'attendance_date'])
            ->groupBy('employee_id')
            ->map(fn (Collection $rows) => $rows->mapWithKeys(fn (Attendance $a) => [$a->attendance_date->toDateString() => true]));

        $leaves = Leave::query()
            ->whereIn('employee_id', $ids)
            ->where('status', Leave::STATUS_APPROVED)
            ->whereDate('start_date', '<=', $to)
            ->whereDate('end_date', '>=', $from)
            ->get(['employee_id', 'start_date', 'end_date'])
            ->groupBy('employee_id');

        $holidays = Holiday::query()->published()->overlapping($from, $to)->get(['branch_id', 'start_date', 'end_date']);

        $result = [];
        foreach ($employees as $employee) {
            $shift = $employee->officeShift ?? $defaultShift;
            $employeeHolidays = $holidays->filter(fn (Holiday $h) => $h->branch_id === null || $h->branch_id === $employee->branch_id);
            $employeeLeaves = $leaves->get($employee->id, collect());
            $present = $presentDates->get($employee->id, collect());

            for ($date = $start; $date->lte($end); $date = $date->addDay()) {
                $key = $date->toDateString();
                $result[$employee->id][$key] = match (true) {
                    $present->has($key) => self::PRESENT,
                    ($employee->joining_date && $date->lt($employee->joining_date))
                        || ($employee->exit_date && $date->gt($employee->exit_date)) => self::NOT_EMPLOYED,
                    $employeeLeaves->contains(fn (Leave $l) => $l->start_date->lte($date) && $l->end_date->gte($date)) => self::LEAVE,
                    $employeeHolidays->contains(fn (Holiday $h) => $h->start_date->lte($date) && $h->end_date->gte($date)) => self::HOLIDAY,
                    $shift && ! $this->worksOn($shift, $date) => self::OFF_DAY,
                    $key > $today => '',
                    default => self::ABSENT,
                };
            }
        }

        return $result;
    }

    /** "HH:MM" strings summed. */
    public function sumHhmm(iterable $values): string
    {
        $minutes = 0;
        foreach ($values as $value) {
            if ($value && str_contains($value, ':')) {
                [$h, $m] = array_map('intval', explode(':', $value));
                $minutes += $h * 60 + $m;
            }
        }

        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    private function worksOn(OfficeShift $shift, CarbonImmutable $date): bool
    {
        $day = strtolower($date->englishDayOfWeek);

        return $shift->{"{$day}_in"} !== null || $shift->{"{$day}_out"} !== null;
    }
}
