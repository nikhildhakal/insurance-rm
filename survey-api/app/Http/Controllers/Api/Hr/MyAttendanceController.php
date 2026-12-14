<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\ClockAttendanceRequest;
use App\Http\Resources\Hr\AttendanceResource;
use App\Models\Attendance;
use App\Models\Employee;
use App\Services\Hr\AttendanceService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The signed-in employee's own attendance: today's state, a month of records,
 * and check-in / check-out with GPS position and a camera photo.
 */
class MyAttendanceController extends Controller
{
    public function __construct(private AttendanceService $attendance) {}

    public function show(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('clock attendance'), 403);
        $employee = $this->employee($request);
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);

        $month = CarbonImmutable::createFromFormat(
            'Y-m-d',
            ($request->query('month') ?: $this->attendance->now()->format('Y-m')).'-01',
            $this->attendance->timezone(),
        );

        $records = Attendance::query()
            ->where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()])
            ->orderByDesc('attendance_date')->orderByDesc('clock_in')
            ->get();

        return response()->json([
            'today' => $this->attendance->todaySummary($employee),
            'month' => $month->format('Y-m'),
            'records' => AttendanceResource::collection($records)->resolve($request),
        ]);
    }

    public function clockIn(ClockAttendanceRequest $request): JsonResponse
    {
        $employee = $this->employee($request);
        $attendance = $this->attendance->clockIn($employee, $request->location(), $request->file('photo'), $request->ip());

        return response()->json([
            'attendance' => (new AttendanceResource($attendance))->resolve($request),
            'today' => $this->attendance->todaySummary($employee),
        ], 201);
    }

    public function clockOut(ClockAttendanceRequest $request): JsonResponse
    {
        $employee = $this->employee($request);
        $attendance = $this->attendance->clockOut($employee, $request->location(), $request->file('photo'), $request->ip());

        return response()->json([
            'attendance' => (new AttendanceResource($attendance))->resolve($request),
            'today' => $this->attendance->todaySummary($employee),
        ]);
    }

    private function employee(Request $request): Employee
    {
        $employee = Employee::find($request->user()->id);
        abort_if(! $employee, 404, 'No employee record exists for this user. Ask HR to add you as an employee.');

        return $employee;
    }
}
