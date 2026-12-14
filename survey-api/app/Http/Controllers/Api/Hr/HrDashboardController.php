<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AwardType;
use App\Models\Branch;
use App\Models\Country;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\EmployeeStatus;
use App\Models\FiscalYear;
use App\Models\Leave;
use App\Models\HierarchyLevel;
use App\Models\HrDepartment;
use App\Models\OfficeShift;
use App\Models\QualificationEducationLevel;
use App\Models\QualificationLanguage;
use App\Models\QualificationSkill;
use App\Models\RelationType;
use App\Models\TerminationType;
use App\Models\Travel;
use App\Models\TravelType;
use App\Models\Vehicle;
use App\Models\VehicleLog;
use App\Models\WarningType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class HrDashboardController extends Controller
{
    private const LIST_LIMIT = 5;

    /** KPIs, breakdowns and short lists for the HR dashboard. */
    public function index(): JsonResponse
    {
        $today = now()->startOfDay();

        $total = Employee::count();
        $active = Employee::where('is_active', true)->count();

        return response()->json([
            'kpis' => [
                'total_employees' => $total,
                'active_employees' => $active,
                'inactive_employees' => $total - $active,
                'joined_this_month' => Employee::where('joining_date', '>=', $today->copy()->startOfMonth())->count(),
                'departments' => HrDepartment::where('is_active', true)->count(),
                'designations' => Designation::where('is_active', true)->count(),
                'present_today' => Attendance::whereDate('attendance_date', $today)->distinct()->count('employee_id'),
                'on_leave_today' => Leave::where('status', Leave::STATUS_APPROVED)
                    ->whereDate('start_date', '<=', $today)
                    ->whereDate('end_date', '>=', $today)
                    ->distinct()->count('employee_id'),
                'pending_leaves' => Leave::where('status', Leave::STATUS_PENDING)->count(),
                'pending_travels' => Travel::where('status', Travel::STATUS_PENDING)->count(),
                'branches' => Branch::active()->count(),
                'branches_with_employees' => Employee::whereNotNull('branch_id')->distinct()->count('branch_id'),
                'vehicles' => Vehicle::active()->count(),
                'logbook_entries_this_month' => VehicleLog::whereDate('log_date', '>=', $today->copy()->startOfMonth())->count(),
            ],
            'by_department' => $this->breakdown('hr_department_id', HrDepartment::pluck('name', 'id')),
            'by_branch' => $this->breakdown('branch_id', Branch::pluck('branch_name_english', 'id')),
            'by_gender' => Employee::query()
                ->select(DB::raw("COALESCE(NULLIF(gender, ''), 'Unspecified') as label"), DB::raw('COUNT(*) as total'))
                ->groupBy('label')
                ->orderByDesc('total')
                ->get(),
            'recent_joiners' => $this->employeeList(
                Employee::whereNotNull('joining_date')->orderByDesc('joining_date')
            ),
            'upcoming_exits' => $this->employeeList(
                Employee::whereBetween('exit_date', [$today, $today->copy()->addDays(30)])->orderBy('exit_date')
            ),
        ]);
    }

    /** Lookup lists used by HR filters and forms. */
    /** Without "view employees" (an employee on their own profile) the employee list is left out. */
    public function lookups(Request $request): JsonResponse
    {
        return response()->json([
            'departments' => HrDepartment::orderBy('name')->get(['id', 'name', 'is_active']),
            'designations' => Designation::orderBy('name')->get(['id', 'name', 'hr_department_id', 'is_active']),
            'employee_statuses' => EmployeeStatus::orderBy('title')->get(['id', 'title']),
            'office_shifts' => OfficeShift::orderBy('shift_name')->get(['id', 'shift_name', 'is_default']),
            'branches' => Branch::active()->orderBy('branch_name_english')->get(['id', 'branch_name_english']),
            'fiscal_years' => FiscalYear::query()
                ->whereNotNull('start_date')
                ->orderByDesc('start_date')
                ->get(['id', 'fiscal_year', 'start_date', 'end_date', 'is_default']),
            'award_types' => AwardType::orderBy('name')->get(['id', 'name']),
            'warning_types' => WarningType::orderBy('name')->get(['id', 'name']),
            'termination_types' => TerminationType::orderBy('name')->get(['id', 'name']),
            'travel_types' => TravelType::orderBy('name')->get(['id', 'name']),
            'vehicles' => Vehicle::orderBy('vehicle_no')->get(['id', 'vehicle_no', 'name', 'is_active']),
            'relation_types' => RelationType::orderBy('name')->get(['id', 'name']),
            'education_levels' => QualificationEducationLevel::orderBy('name')->get(['id', 'name']),
            'languages' => QualificationLanguage::orderBy('name')->get(['id', 'name']),
            'skills' => QualificationSkill::orderBy('name')->get(['id', 'name']),
            'countries' => Country::orderBy('name')->get(['id', 'name']),
            // Work provinces as stored on branches.province ("1".."7").
            'provinces' => collect(EmployeeController::PROVINCES)
                ->map(fn ($name, $id) => ['id' => (string) $id, 'name' => $name])->values(),
            // Levels an incharge can be assigned to (not Staff), top first.
            'hierarchy_levels' => HierarchyLevel::query()
                ->where('scope', '!=', HierarchyLevel::SCOPE_NONE)
                ->orderBy('rank')
                ->get(['id', 'name', 'rank', 'scope', 'is_active']),
            'employees' => ! $request->user()->can('view employees') ? [] : Employee::where('is_active', true)
                ->orderBy('first_name')->orderBy('last_name')
                ->get(['id', 'first_name', 'last_name', 'staff_id'])
                ->map(fn (Employee $e) => ['id' => $e->id, 'name' => $e->full_name, 'staff_id' => $e->staff_id]),
        ]);
    }

    /**
     * Employee counts grouped by a foreign key, labelled from $names.
     *
     * @param  Collection<int, string>  $names
     */
    private function breakdown(string $column, $names): array
    {
        return Employee::query()
            ->select($column, DB::raw('COUNT(*) as total'))
            ->groupBy($column)
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'id' => $row->{$column},
                'label' => $row->{$column} ? ($names[$row->{$column}] ?? 'Unknown') : 'Unassigned',
                'total' => (int) $row->total,
            ])
            ->all();
    }

    private function employeeList($query): array
    {
        return $query
            ->with(['department:id,name', 'designation:id,name', 'branch:id,branch_name_english'])
            ->limit(self::LIST_LIMIT)
            ->get()
            ->map(fn (Employee $e) => [
                'id' => $e->id,
                'name' => $e->full_name,
                'staff_id' => $e->staff_id,
                'department' => $e->department?->name,
                'designation' => $e->designation?->name,
                'branch' => $e->branch?->branch_name_english,
                'joining_date' => $e->joining_date?->toDateString(),
                'exit_date' => $e->exit_date?->toDateString(),
            ])
            ->all();
    }
}
