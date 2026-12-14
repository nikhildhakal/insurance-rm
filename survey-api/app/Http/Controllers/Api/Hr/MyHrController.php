<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\FiscalYear;
use App\Models\Leave;
use App\Models\LeaveType;
use App\Models\Travel;
use App\Models\TravelType;
use App\Models\Vehicle;
use App\Models\VehicleLog;
use App\Services\Hr\AttendanceService;
use App\Services\Hr\LeaveService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Self-service for the signed-in employee (employees.id == users.id):
 * the employee dashboard, the employee's own travel requests and vehicle
 * logbook entries.
 * Leave requests go through LeaveController, which already handles "own" leave.
 */
class MyHrController extends Controller
{
    private const RECENT = 5;

    public function __construct(private LeaveService $leaves, private AttendanceService $attendance) {}

    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->canAny(['view own employee profile', 'request leave', 'request travel', 'submit logbook', 'clock attendance']), 403);

        $employee = Employee::with(['designation:id,name', 'department:id,name', 'branch:id,branch_name_english', 'officeShift:id,shift_name', 'user'])
            ->find($user->id);
        abort_if(! $employee, 404, 'No employee record exists for this user. Ask HR to add you as an employee.');

        $fiscalYear = $this->currentFiscalYear();

        return response()->json([
            'profile' => [
                'id' => $employee->id,
                'full_name' => $employee->full_name,
                'staff_id' => $employee->staff_id,
                'email' => $employee->email ?: $employee->user?->email,
                'contact_no' => $employee->contact_no,
                'designation' => $employee->designation?->name,
                'department' => $employee->department?->name,
                'branch' => $employee->branch?->branch_name_english,
                'office_shift' => $employee->officeShift?->shift_name,
                'joining_date' => $employee->joining_date?->toDateString(),
                'photo_url' => $employee->user?->profile_photo_url,
            ],
            'can' => [
                'request_leave' => $user->can('request leave'),
                'request_travel' => $user->can('request travel'),
                'submit_logbook' => $user->can('submit logbook'),
                'clock_attendance' => $user->can('clock attendance'),
            ],
            'attendance_today' => $user->can('clock attendance') ? $this->attendance->todaySummary($employee) : null,
            'fiscal_year' => $fiscalYear ? ['id' => $fiscalYear->id, 'name' => $fiscalYear->fiscal_year] : null,
            'leave_balances' => $fiscalYear ? $this->leaves->summary($employee->id, $fiscalYear) : [],
            'recent_leaves' => Leave::query()
                ->with('leaveType:id,name')
                ->where('employee_id', $employee->id)
                ->latest('start_date')->latest('id')
                ->limit(self::RECENT)
                ->get()
                ->map(fn (Leave $leave) => [
                    'id' => $leave->id,
                    'leave_type' => $leave->leaveType?->name,
                    'start_date' => $leave->start_date->toDateString(),
                    'end_date' => $leave->end_date->toDateString(),
                    'half_day' => $leave->half_day,
                    'total_days' => $leave->total_days,
                    'status' => $leave->status,
                ]),
            'recent_travels' => $employee->travels()->with('travelType:id,name')->limit(self::RECENT)->get()
                ->map(fn (Travel $travel) => $this->presentTravel($travel)),
            'recent_logbooks' => $employee->vehicleLogs()->with('vehicle:id,vehicle_no,name')->limit(self::RECENT)->get()
                ->map(fn (VehicleLog $log) => $this->presentLog($log)),
            // What the leave and travel forms need; employees cannot read /hr/lookups.
            'lookups' => [
                'fiscal_years' => FiscalYear::query()
                    ->whereNotNull('start_date')
                    ->orderByDesc('start_date')
                    ->get(['id', 'fiscal_year', 'start_date', 'end_date']),
                'leave_types' => LeaveType::query()->active()->orderBy('name')->get(['id', 'name', 'is_active']),
                'travel_types' => TravelType::orderBy('name')->get(['id', 'name']),
                'vehicles' => Vehicle::active()->orderBy('vehicle_no')->get(['id', 'vehicle_no', 'name']),
            ],
        ]);
    }

    /** A travel request for oneself; it always starts as pending for HR to approve. */
    public function storeTravel(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->can('request travel'), 403);
        abort_if(! Employee::whereKey($user->id)->exists(), 422, 'No employee record exists for this user. Ask HR to add you as an employee.');

        $data = $request->validate([
            'travel_type_id' => ['nullable', 'integer', 'exists:travel_types,id'],
            'purpose_of_visit' => ['required', 'string', 'max:191'],
            'place_of_visit' => ['required', 'string', 'max:191'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'expected_budget' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'travel_mode' => ['nullable', Rule::in(Travel::TRAVEL_MODES)],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $travel = Travel::create($data + ['employee_id' => $user->id, 'status' => Travel::STATUS_PENDING]);

        return response()->json($this->presentTravel($travel->load('travelType:id,name')), 201);
    }

    /** A logbook entry by the signed-in employee, for an active vehicle. */
    public function storeLogbook(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->can('submit logbook'), 403);
        abort_if(! Employee::whereKey($user->id)->exists(), 422, 'No employee record exists for this user. Ask HR to add you as an employee.');

        $rules = CoreHrController::logbookRules();
        $rules['vehicle_id'][] = Rule::exists('vehicles', 'id')->where('is_active', true);
        $data = $request->validate($rules, ['vehicle_id.exists' => 'Choose an active vehicle.']);

        $log = VehicleLog::create($data + ['employee_id' => $user->id, 'created_by' => $user->id]);

        return response()->json($this->presentLog($log->load('vehicle:id,vehicle_no,name')), 201);
    }

    private function presentLog(VehicleLog $log): array
    {
        return [
            'id' => $log->id,
            'vehicle_no' => $log->vehicle?->vehicle_no,
            'purpose_of_visit' => $log->purpose_of_visit,
            'visit_location' => $log->visit_location,
            'log_date' => $log->log_date?->toDateString(),
            'starting_km' => $log->starting_km,
            'ending_km' => $log->ending_km,
            'distance_km' => $log->distance_km,
            'fuel_quantity' => $log->fuel_quantity,
            'fuel_amount' => $log->fuel_amount,
        ];
    }

    private function presentTravel(Travel $travel): array
    {
        return [
            'id' => $travel->id,
            'travel_type' => $travel->travelType?->name,
            'purpose_of_visit' => $travel->purpose_of_visit,
            'place_of_visit' => $travel->place_of_visit,
            'start_date' => $travel->start_date?->toDateString(),
            'end_date' => $travel->end_date?->toDateString(),
            'travel_mode' => $travel->travel_mode,
            'expected_budget' => $travel->expected_budget,
            'status' => $travel->status,
        ];
    }

    private function currentFiscalYear(): ?FiscalYear
    {
        $today = CarbonImmutable::today();

        return FiscalYear::query()->whereDate('start_date', '<=', $today)->whereDate('end_date', '>=', $today)->first()
            ?? FiscalYear::query()->where('is_default', true)->first();
    }
}
