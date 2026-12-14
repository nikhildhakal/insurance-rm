<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hr\SaveAttendanceRecordRequest;
use App\Http\Resources\Hr\AttendanceResource;
use App\Models\Attendance;
use App\Models\Employee;
use App\Services\Hr\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * HR adds, corrects and deletes attendance sessions ("manage attendances").
 * Durations (late, rest, worked, early leave, overtime) are always recomputed
 * for the affected day.
 */
class AttendanceRecordController extends Controller
{
    public function __construct(private AttendanceService $attendance) {}

    /** One employee's sessions in a date range, newest first. */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $records = Attendance::query()
            ->with('editor:id,name')
            ->where('employee_id', $filters['employee_id'])
            ->whereBetween('attendance_date', [$filters['from'], $filters['to']])
            ->orderByDesc('attendance_date')->orderByDesc('clock_in')
            ->get();

        return response()->json(['records' => AttendanceResource::collection($records)->resolve($request)]);
    }

    public function store(SaveAttendanceRecordRequest $request): JsonResponse
    {
        $data = $request->validated();
        $attendance = $this->attendance->createManual(Employee::findOrFail($data['employee_id']), $data, $request->user()->id);

        return response()->json((new AttendanceResource($attendance->load('editor:id,name')))->resolve($request), 201);
    }

    public function update(SaveAttendanceRecordRequest $request, Attendance $attendance): JsonResponse
    {
        $attendance = $this->attendance->updateManual($attendance, $request->validated(), $request->user()->id);

        return response()->json((new AttendanceResource($attendance->load('editor:id,name')))->resolve($request));
    }

    public function destroy(Request $request, Attendance $attendance): JsonResponse
    {
        $this->attendance->delete($attendance, $request->user()->id);

        return response()->json(['message' => 'Attendance deleted']);
    }
}
