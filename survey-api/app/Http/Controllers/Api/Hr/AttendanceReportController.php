<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Controller;
use App\Http\Resources\Hr\AttendanceResource;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\HrDepartment;
use App\Services\Hr\AttendanceReportService;
use App\Services\Hr\AttendanceService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * HR attendance reports ("view attendances"): one day's check-ins with
 * everyone else's status, and a month grid of day statuses per employee.
 */
class AttendanceReportController extends Controller
{
    private const STATUS_LABELS = [
        AttendanceReportService::LEAVE => 'On Leave',
        AttendanceReportService::HOLIDAY => 'Holiday',
        AttendanceReportService::OFF_DAY => 'Off Day',
        AttendanceReportService::ABSENT => 'Absent',
    ];

    public function __construct(
        private AttendanceReportService $reports,
        private AttendanceService $attendance,
    ) {}

    /** Filter options; users with "view attendances" may not be able to read /hr/lookups. */
    public function lookups(): JsonResponse
    {
        return response()->json([
            'branches' => Branch::active()->orderBy('branch_name_english')->get(['id', 'branch_name_english']),
            'departments' => HrDepartment::orderBy('name')->get(['id', 'name']),
            'employees' => Employee::query()->orderBy('first_name')->orderBy('last_name')
                ->get(['id', 'first_name', 'last_name', 'staff_id', 'branch_id', 'hr_department_id'])
                ->map(fn (Employee $e) => [
                    'id' => $e->id, 'name' => $e->full_name, 'staff_id' => $e->staff_id,
                    'branch_id' => $e->branch_id, 'hr_department_id' => $e->hr_department_id,
                ]),
            'today' => $this->attendance->now()->toDateString(),
        ]);
    }

    /**
     * Each check-in on the date as a row, plus one row per in-scope employee
     * without a check-in showing why (absent, leave, holiday, off day).
     */
    public function daily(Request $request): JsonResponse
    {
        $filters = $this->filters($request, ['date' => ['nullable', 'date_format:Y-m-d']]);
        $date = CarbonImmutable::parse($filters['date'] ?? $this->attendance->now()->toDateString(), $this->attendance->timezone())->startOfDay();

        $employees = $this->reports->employees($filters);
        $statuses = $this->reports->dayStatuses($employees, $date, $date);
        $sessions = Attendance::query()
            ->whereIn('employee_id', $employees->modelKeys())
            ->whereDate('attendance_date', $date->toDateString())
            ->orderBy('clock_in')
            ->get()
            ->groupBy('employee_id');

        $rows = [];
        foreach ($employees as $employee) {
            $base = $this->employeeColumns($employee);
            $own = $sessions->get($employee->id);
            if ($own) {
                foreach ($own as $session) {
                    $rows[] = $base + (new AttendanceResource($session))->resolve($request) + ['status' => 'Present'];
                }

                continue;
            }

            $code = $statuses[$employee->id][$date->toDateString()] ?? '';
            if (! isset(self::STATUS_LABELS[$code])) {
                continue; // not employed that day
            }
            $rows[] = $base + ['id' => "e{$employee->id}", 'attendance_date' => $date->toDateString(), 'status' => self::STATUS_LABELS[$code]];
        }

        $present = $sessions->keys()->count();
        $codes = collect($statuses)->map(fn ($days) => $days[$date->toDateString()] ?? '');

        return response()->json([
            'date' => $date->toDateString(),
            'summary' => [
                'employees' => $codes->reject(fn ($c) => $c === AttendanceReportService::NOT_EMPLOYED)->count(),
                'present' => $present,
                'absent' => $codes->filter(fn ($c) => $c === AttendanceReportService::ABSENT)->count(),
                'on_leave' => $codes->filter(fn ($c) => $c === AttendanceReportService::LEAVE)->count(),
                'late' => $sessions->filter(fn ($s) => $s->first()->time_late !== '00:00')->count(),
                'checked_in_now' => $sessions->filter(fn ($s) => $s->contains(fn (Attendance $a) => $a->clock_in_out))->count(),
            ],
            'rows' => $rows,
        ]);
    }

    /** Day status per employee for a month, with worked days and hours. */
    public function monthly(Request $request): JsonResponse
    {
        $filters = $this->filters($request, ['month' => ['nullable', 'date_format:Y-m']]);
        $month = CarbonImmutable::createFromFormat(
            'Y-m-d',
            ($filters['month'] ?? $this->attendance->now()->format('Y-m')).'-01',
            $this->attendance->timezone(),
        )->startOfDay();
        $start = $month->startOfMonth();
        $end = $month->endOfMonth()->startOfDay();

        $employees = $this->reports->employees($filters);
        $statuses = $this->reports->dayStatuses($employees, $start, $end);
        $worked = Attendance::query()
            ->whereIn('employee_id', $employees->modelKeys())
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->get(['employee_id', 'total_work'])
            ->groupBy('employee_id');

        $days = [];
        for ($date = $start; $date->lte($end); $date = $date->addDay()) {
            $days[] = ['date' => $date->toDateString(), 'day' => $date->format('d'), 'weekday' => $date->format('D')];
        }

        $rows = $employees
            // Skip employees not employed at all during the month.
            ->filter(fn (Employee $e) => collect($statuses[$e->id] ?? [])->contains(fn ($c) => $c !== AttendanceReportService::NOT_EMPLOYED))
            ->map(function (Employee $employee) use ($statuses, $worked) {
                $codes = collect($statuses[$employee->id]);
                $counts = $codes->countBy();

                return $this->employeeColumns($employee) + [
                    'days' => $codes->mapWithKeys(fn ($code, $date) => [substr($date, 8, 2) => $code])->all(),
                    'worked_days' => $counts->get(AttendanceReportService::PRESENT, 0),
                    'absent_days' => $counts->get(AttendanceReportService::ABSENT, 0),
                    'leave_days' => $counts->get(AttendanceReportService::LEAVE, 0),
                    'total_worked_hours' => $this->reports->sumHhmm($worked->get($employee->id, collect())->pluck('total_work')),
                ];
            })
            ->values();

        return response()->json([
            'month' => $month->format('Y-m'),
            'days' => $days,
            'rows' => $rows,
        ]);
    }

    private function filters(Request $request, array $extra): array
    {
        return $request->validate($extra + [
            'branch_id' => ['nullable', 'integer'],
            'hr_department_id' => ['nullable', 'integer'],
            'employee_id' => ['nullable', 'integer'],
        ]);
    }

    private function employeeColumns(Employee $employee): array
    {
        return [
            'employee_id' => $employee->id,
            'employee_name' => $employee->full_name,
            'staff_id' => $employee->staff_id,
            'branch' => $employee->branch?->branch_name_english,
            'department' => $employee->department?->name,
        ];
    }
}
