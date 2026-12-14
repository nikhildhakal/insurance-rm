<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Controller;
use App\Models\Award;
use App\Models\Complaint;
use App\Models\Employee;
use App\Models\Promotion;
use App\Models\Resignation;
use App\Models\Termination;
use App\Models\Transfer;
use App\Models\Travel;
use App\Models\VehicleLog;
use App\Models\Warning;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Core HR records: promotions, awards, transfers, resignations, complaints,
 * warnings, terminations, travels and the vehicle logbook. The {resource} route segment picks the record type;
 * "view <resource>" lists them and "manage <resource>" changes them.
 *
 * Saving also updates the employee:
 *  - a transfer moves the employee to its "to" department and/or branch;
 *  - a resignation or termination sets the employee's exit date, and deleting
 *    it clears that exit date again if it still matches.
 */
class CoreHrController extends Controller
{
    public const RESOURCES = ['promotions', 'awards', 'transfers', 'resignations', 'complaints', 'warnings', 'terminations', 'travels', 'logbooks'];

    private const MODELS = [
        'promotions' => Promotion::class,
        'awards' => Award::class,
        'transfers' => Transfer::class,
        'resignations' => Resignation::class,
        'complaints' => Complaint::class,
        'warnings' => Warning::class,
        'terminations' => Termination::class,
        'travels' => Travel::class,
        'logbooks' => VehicleLog::class,
    ];

    /** Statuses a record type can be filtered by; types not listed have no status. */
    private const STATUSES = [
        'complaints' => Complaint::STATUSES,
        'warnings' => Complaint::STATUSES,
        'travels' => Travel::STATUSES,
    ];

    /** The date each record type is listed, filtered and sorted by. */
    private const DATE_COLUMNS = [
        'promotions' => 'promotion_date',
        'awards' => 'award_date',
        'transfers' => 'transfer_date',
        'resignations' => 'resignation_date',
        'complaints' => 'complaint_date',
        'warnings' => 'warning_date',
        'terminations' => 'termination_date',
        'travels' => 'start_date',
        'logbooks' => 'log_date',
    ];

    private const EMPLOYEE_COLUMNS = 'id,first_name,last_name,staff_id';

    public function index(Request $request, string $resource): JsonResponse
    {
        $this->authorizeFor($request, 'view', $resource);

        $filters = $request->validate([
            'employee_id' => ['nullable', 'integer'],
            'vehicle_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(self::STATUSES[$resource] ?? [])],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $date = self::DATE_COLUMNS[$resource];

        $page = $this->query($resource)
            ->when($filters['employee_id'] ?? null, fn (Builder $q, $id) => $resource === 'complaints'
                ? $q->where(fn ($q) => $q->where('complaint_from', $id)->orWhere('complaint_against', $id))
                : $q->where('employee_id', $id))
            ->when($resource === 'logbooks' ? ($filters['vehicle_id'] ?? null) : null, fn (Builder $q, $id) => $q->where('vehicle_id', $id))
            ->when($filters['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->when($filters['from'] ?? null, fn (Builder $q, $from) => $q->whereDate($date, '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $q, $to) => $q->whereDate($date, '<=', $to))
            ->latest($date)
            ->latest('id')
            ->paginate($filters['per_page'] ?? 20);

        return response()->json($page);
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        $this->authorizeFor($request, 'manage', $resource);
        $data = $this->validated($request, $resource);
        if ($resource === 'logbooks') {
            $data['created_by'] = $request->user()->id;
        }

        $record = DB::transaction(function () use ($resource, $data) {
            if ($resource === 'transfers') {
                $data = $this->withCurrentPlacement($data);
            }
            $record = (self::MODELS[$resource])::create($data);
            $this->afterSave($resource, $record);

            return $record;
        });

        return response()->json($this->query($resource)->findOrFail($record->id), 201);
    }

    public function update(Request $request, string $resource, int $id): JsonResponse
    {
        $this->authorizeFor($request, 'manage', $resource);
        $record = (self::MODELS[$resource])::findOrFail($id);
        $data = $this->validated($request, $resource);

        DB::transaction(function () use ($resource, $record, $data) {
            $previous = clone $record;
            $record->update($data);
            $this->clearExitDate($resource, $previous, $record);
            $this->afterSave($resource, $record);
        });

        return response()->json($this->query($resource)->findOrFail($id));
    }

    public function destroy(Request $request, string $resource, int $id): JsonResponse
    {
        $this->authorizeFor($request, 'manage', $resource);
        $record = (self::MODELS[$resource])::findOrFail($id);

        DB::transaction(function () use ($resource, $record) {
            $record->delete();
            $this->clearExitDate($resource, $record);
        });

        return response()->json(['message' => 'Deleted']);
    }

    /** Validated input; an empty status falls back to the column default (unsolved / pending). */
    private function validated(Request $request, string $resource): array
    {
        $data = $request->validate($this->rules($resource));
        if (array_key_exists('status', $data) && $data['status'] === null) {
            unset($data['status']);
        }

        return $data;
    }

    private function authorizeFor(Request $request, string $ability, string $resource): void
    {
        // Managing a record type includes seeing it.
        $allowed = $ability === 'view'
            ? $request->user()->canAny(["view {$resource}", "manage {$resource}"])
            : $request->user()->can("manage {$resource}");

        abort_unless($allowed, 403);
    }

    private function query(string $resource): Builder
    {
        $employee = 'employee:'.self::EMPLOYEE_COLUMNS;

        return match ($resource) {
            'promotions', 'resignations' => (self::MODELS[$resource])::query()->with($employee),
            'awards' => Award::query()->with([$employee, 'awardType:id,name']),
            'transfers' => Transfer::query()->with([
                $employee,
                'fromDepartment:id,name', 'toDepartment:id,name',
                'fromBranch:id,branch_name_english', 'toBranch:id,branch_name_english',
            ]),
            'complaints' => Complaint::query()->with([
                'complainant:'.self::EMPLOYEE_COLUMNS, 'accused:'.self::EMPLOYEE_COLUMNS,
            ]),
            'warnings' => Warning::query()->with([$employee, 'warningType:id,name']),
            'terminations' => Termination::query()->with([$employee, 'terminationType:id,name']),
            'travels' => Travel::query()->with([$employee, 'travelType:id,name']),
            'logbooks' => VehicleLog::query()->with([$employee, 'vehicle:id,vehicle_no,name']),
        };
    }

    private function rules(string $resource): array
    {
        $employee = ['required', 'integer', 'exists:employees,id'];
        $text = ['nullable', 'string', 'max:5000'];
        $status = ['nullable', Rule::in(self::STATUSES[$resource] ?? [])];
        $money = ['nullable', 'numeric', 'min:0', 'max:999999999999'];

        return match ($resource) {
            'promotions' => [
                'employee_id' => $employee,
                'promotion_title' => ['required', 'string', 'max:100'],
                'promotion_date' => ['required', 'date'],
                'description' => $text,
            ],
            'awards' => [
                'employee_id' => $employee,
                'award_type_id' => ['nullable', 'integer', 'exists:award_types,id'],
                'award_date' => ['required', 'date'],
                'gift' => ['nullable', 'string', 'max:191'],
                'cash' => $money,
                'award_information' => $text,
            ],
            'transfers' => [
                'employee_id' => $employee,
                'from_hr_department_id' => ['nullable', 'integer', 'exists:hr_departments,id'],
                'to_hr_department_id' => ['nullable', 'required_without:to_branch_id', 'integer', 'exists:hr_departments,id'],
                'from_branch_id' => ['nullable', 'integer', 'exists:branches,id'],
                'to_branch_id' => ['nullable', 'integer', 'exists:branches,id'],
                'transfer_date' => ['required', 'date'],
                'description' => $text,
            ],
            'resignations' => [
                'employee_id' => $employee,
                'notice_date' => ['nullable', 'date', 'before_or_equal:resignation_date'],
                'resignation_date' => ['required', 'date'],
                'description' => $text,
            ],
            'complaints' => [
                'complaint_from' => $employee,
                'complaint_against' => [...$employee, 'different:complaint_from'],
                'complaint_title' => ['required', 'string', 'max:191'],
                'complaint_date' => ['required', 'date'],
                'status' => $status,
                'description' => $text,
            ],
            'warnings' => [
                'employee_id' => $employee,
                'warning_type_id' => ['nullable', 'integer', 'exists:warning_types,id'],
                'subject' => ['required', 'string', 'max:191'],
                'warning_date' => ['required', 'date'],
                'status' => $status,
                'description' => $text,
            ],
            'terminations' => [
                'employee_id' => $employee,
                'termination_type_id' => ['nullable', 'integer', 'exists:termination_types,id'],
                'notice_date' => ['required', 'date', 'before_or_equal:termination_date'],
                'termination_date' => ['required', 'date'],
                'description' => $text,
            ],
            'travels' => [
                'employee_id' => $employee,
                'travel_type_id' => ['nullable', 'integer', 'exists:travel_types,id'],
                'purpose_of_visit' => ['required', 'string', 'max:191'],
                'place_of_visit' => ['required', 'string', 'max:191'],
                'start_date' => ['required', 'date'],
                'end_date' => ['required', 'date', 'after_or_equal:start_date'],
                'expected_budget' => $money,
                'actual_budget' => $money,
                'travel_mode' => ['nullable', Rule::in(Travel::TRAVEL_MODES)],
                'status' => $status,
                'description' => $text,
            ],
            'logbooks' => self::logbookRules() + [
                'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            ],
        };
    }

    /** Logbook entry fields shared with the employee's own entry (MyHrController). */
    public static function logbookRules(): array
    {
        $km = ['numeric', 'min:0', 'max:9999999999'];

        return [
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'purpose_of_visit' => ['required', 'string', 'max:191'],
            'visit_location' => ['required', 'string', 'max:191'],
            'starting_km' => ['required', ...$km],
            'ending_km' => ['nullable', ...$km, 'gte:starting_km'],
            'log_date' => ['required', 'date'],
            'fuel_quantity' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'fuel_amount' => ['required', 'numeric', 'min:0', 'max:999999999999'],
        ];
    }

    /** A new transfer's "from" side defaults to where the employee is now. */
    private function withCurrentPlacement(array $data): array
    {
        $employee = Employee::findOrFail($data['employee_id']);
        $data['from_hr_department_id'] ??= $employee->hr_department_id;
        $data['from_branch_id'] ??= $employee->branch_id;

        return $data;
    }

    private function afterSave(string $resource, Model $record): void
    {
        match ($resource) {
            'transfers' => Employee::whereKey($record->employee_id)->update(array_filter([
                'hr_department_id' => $record->to_hr_department_id,
                'branch_id' => $record->to_branch_id,
            ])),
            'resignations' => Employee::whereKey($record->employee_id)->update(['exit_date' => $record->resignation_date]),
            'terminations' => Employee::whereKey($record->employee_id)->update(['exit_date' => $record->termination_date]),
            default => null,
        };
    }

    /**
     * Clear the exit date a resignation or termination set, if the employee still
     * has it. On update this only applies when the record moved to another employee.
     */
    private function clearExitDate(string $resource, Model $old, ?Model $new = null): void
    {
        $column = ['resignations' => 'resignation_date', 'terminations' => 'termination_date'][$resource] ?? null;
        if (! $column || ($new && $new->employee_id === $old->employee_id)) {
            return;
        }

        Employee::whereKey($old->employee_id)
            ->whereDate('exit_date', $old->{$column})
            ->update(['exit_date' => null]);
    }
}
