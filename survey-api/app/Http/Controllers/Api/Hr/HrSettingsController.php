<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Controller;
use App\Models\AwardType;
use App\Models\Designation;
use App\Models\EmployeeStatus;
use App\Models\HierarchyLevel;
use App\Models\HrDepartment;
use App\Models\OfficeShift;
use App\Models\QualificationEducationLevel;
use App\Models\QualificationLanguage;
use App\Models\QualificationSkill;
use App\Models\RelationType;
use App\Models\TerminationType;
use App\Models\TrainingType;
use App\Models\TravelType;
use App\Models\Vehicle;
use App\Models\WarningType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * CRUD for the HR setup lookups: departments, designations, office shifts,
 * employee statuses, the award, warning, termination and travel types, contact
 * relation types and the qualification education levels, languages and
 * skills, the training types, the company vehicles used by the logbook, and the employee
 * hierarchy levels. The {resource} route
 * segment picks the lookup.
 */
class HrSettingsController extends Controller
{
    public const RESOURCES = [
        'departments', 'designations', 'office-shifts', 'employee-statuses',
        'award-types', 'warning-types', 'termination-types', 'travel-types',
        'relation-types', 'education-levels', 'languages', 'skills', 'vehicles',
        'training-types', 'hierarchy-levels',
    ];

    private const MODELS = [
        'departments' => HrDepartment::class,
        'designations' => Designation::class,
        'office-shifts' => OfficeShift::class,
        'employee-statuses' => EmployeeStatus::class,
        'award-types' => AwardType::class,
        'warning-types' => WarningType::class,
        'termination-types' => TerminationType::class,
        'travel-types' => TravelType::class,
        'relation-types' => RelationType::class,
        'education-levels' => QualificationEducationLevel::class,
        'languages' => QualificationLanguage::class,
        'skills' => QualificationSkill::class,
        'vehicles' => Vehicle::class,
        'training-types' => TrainingType::class,
        'hierarchy-levels' => HierarchyLevel::class,
    ];

    /** Tables of the simple name-only lookups, for the unique rule. */
    private const NAME_TABLES = [
        'award-types' => 'award_types',
        'warning-types' => 'warning_types',
        'termination-types' => 'termination_types',
        'travel-types' => 'travel_types',
        'relation-types' => 'relation_types',
        'education-levels' => 'qualification_education_levels',
        'languages' => 'qualification_languages',
        'skills' => 'qualification_skills',
        'training-types' => 'training_types',
    ];

    /** The records that block deleting a lookup: [relation, plural label]. Default: employees. */
    private const USED_BY = [
        'award-types' => ['awards', 'award(s)'],
        'warning-types' => ['warnings', 'warning(s)'],
        'termination-types' => ['terminations', 'termination(s)'],
        'travel-types' => ['travels', 'travel(s)'],
        'relation-types' => ['contacts', 'emergency contact(s)'],
        'education-levels' => ['qualifications', 'qualification(s)'],
        'languages' => ['qualifications', 'qualification(s)'],
        'skills' => ['qualifications', 'qualification(s)'],
        'vehicles' => ['logs', 'logbook entr(ies); mark the vehicle inactive instead'],
        'training-types' => ['trainings', 'training(s)'],
        'hierarchy-levels' => ['assignments', 'incharge assignment(s)'],
    ];

    public function index(string $resource): JsonResponse
    {
        return response()->json($this->listQuery($resource)->get());
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        $data = $request->validate($this->rules($resource));

        if ($resource === 'hierarchy-levels' && ($error = $this->hierarchyLevelError($data))) {
            return response()->json(['message' => $error], 422);
        }

        $record = DB::transaction(function () use ($resource, $data) {
            $record = (self::MODELS[$resource])::create($data);
            $this->afterSave($resource, $record);

            return $record;
        });

        return response()->json($this->find($resource, $record->id), 201);
    }

    public function update(Request $request, string $resource, int $id): JsonResponse
    {
        $record = (self::MODELS[$resource])::findOrFail($id);
        $data = $request->validate($this->rules($resource, $id));

        if ($resource === 'hierarchy-levels' && ($error = $this->hierarchyLevelError($data, $record))) {
            return response()->json(['message' => $error], 422);
        }

        DB::transaction(function () use ($resource, $record, $data) {
            $record->update($data);
            $this->afterSave($resource, $record);
        });

        return response()->json($this->find($resource, $id));
    }

    public function destroy(string $resource, int $id): JsonResponse
    {
        [$relation, $label] = self::USED_BY[$resource] ?? ['employees', 'employee(s)'];
        $record = (self::MODELS[$resource])::withCount($relation)->findOrFail($id);
        $count = $record->{"{$relation}_count"};

        if ($resource === 'hierarchy-levels' && $record->scope === HierarchyLevel::SCOPE_NONE) {
            return response()->json(['message' => 'The Staff level cannot be deleted.'], 422);
        }

        if ($count > 0) {
            return response()->json([
                'message' => $relation === 'employees'
                    ? "Cannot delete: assigned to {$count} employee(s). Reassign them first."
                    : "Cannot delete: used by {$count} {$label}.",
            ], 422);
        }

        $record->delete();

        return response()->json(['message' => 'Deleted']);
    }

    private function listQuery(string $resource): Builder
    {
        return match ($resource) {
            'departments' => HrDepartment::query()
                ->with('head:id,first_name,last_name')
                ->withCount(['employees', 'designations'])
                ->orderBy('name'),
            'designations' => Designation::query()
                ->with('department:id,name')
                ->withCount('employees')
                ->orderBy('name'),
            'office-shifts' => OfficeShift::query()->withCount('employees')->orderBy('shift_name'),
            'employee-statuses' => EmployeeStatus::query()->withCount('employees')->orderBy('title'),
            'award-types' => AwardType::query()->withCount('awards')->orderBy('name'),
            'warning-types' => WarningType::query()->withCount('warnings')->orderBy('name'),
            'termination-types' => TerminationType::query()->withCount('terminations')->orderBy('name'),
            'travel-types' => TravelType::query()->withCount('travels')->orderBy('name'),
            'relation-types' => RelationType::query()->withCount('contacts')->orderBy('name'),
            'education-levels' => QualificationEducationLevel::query()->withCount('qualifications')->orderBy('name'),
            'languages' => QualificationLanguage::query()->withCount('qualifications')->orderBy('name'),
            'skills' => QualificationSkill::query()->withCount('qualifications')->orderBy('name'),
            'vehicles' => Vehicle::query()->withCount('logs')->orderBy('vehicle_no'),
            'training-types' => TrainingType::query()->withCount('trainings')->orderBy('name'),
            'hierarchy-levels' => HierarchyLevel::query()->withCount('assignments')->orderBy('rank'),
        };
    }

    private function find(string $resource, int $id): Model
    {
        return $this->listQuery($resource)->findOrFail($id);
    }

    private function rules(string $resource, ?int $id = null): array
    {
        $time = ['nullable', 'date_format:H:i,H:i:s'];

        return match ($resource) {
            'departments' => [
                'name' => ['required', 'string', 'max:191', Rule::unique('hr_departments', 'name')->ignore($id)],
                'department_head_id' => ['nullable', 'integer', 'exists:employees,id'],
                'is_active' => ['boolean'],
            ],
            'designations' => [
                'name' => [
                    'required', 'string', 'max:191',
                    Rule::unique('designations', 'name')
                        ->where(fn ($q) => $q->where('hr_department_id', request('hr_department_id')))
                        ->ignore($id),
                ],
                'hr_department_id' => ['nullable', 'integer', 'exists:hr_departments,id'],
                'is_active' => ['boolean'],
            ],
            'office-shifts' => array_merge(
                [
                    'shift_name' => ['required', 'string', 'max:191', Rule::unique('office_shifts', 'shift_name')->ignore($id)],
                    'is_default' => ['boolean'],
                ],
                collect(OfficeShift::DAYS)
                    ->flatMap(fn ($day) => ["{$day}_in" => $time, "{$day}_out" => $time])
                    ->all(),
            ),
            'employee-statuses' => [
                'title' => ['required', 'string', 'max:191', Rule::unique('employee_statuses', 'title')->ignore($id)],
            ],
            'hierarchy-levels' => [
                'name' => ['required', 'string', 'max:100', Rule::unique('hierarchy_levels', 'name')->ignore($id)],
                'rank' => ['required', 'integer', 'min:1', 'max:999', Rule::unique('hierarchy_levels', 'rank')->ignore($id)],
                'scope' => ['required', Rule::in(HierarchyLevel::SCOPES)],
                'is_active' => ['boolean'],
            ],
            'vehicles' => [
                'vehicle_no' => ['required', 'string', 'max:50', Rule::unique('vehicles', 'vehicle_no')->ignore($id)],
                'name' => ['nullable', 'string', 'max:100'],
                'is_active' => ['boolean'],
            ],
            default => [
                'name' => ['required', 'string', 'max:100', Rule::unique(self::NAME_TABLES[$resource], 'name')->ignore($id)],
            ],
        };
    }

    /** Staff (scope none) stays the single, unassignable default level; scopes with incharges are fixed. */
    private function hierarchyLevelError(array $data, ?Model $record = null): ?string
    {
        if ($record && $data['scope'] !== $record->scope) {
            if ($record->scope === HierarchyLevel::SCOPE_NONE) {
                return "The {$record->name} level's scope cannot change.";
            }
            if ($record->assignments()->exists()) {
                return 'Scope cannot change while the level has incharges.';
            }
        }

        $otherNone = HierarchyLevel::where('scope', HierarchyLevel::SCOPE_NONE)
            ->when($record, fn ($q) => $q->whereKeyNot($record->id))
            ->exists();
        if ($data['scope'] === HierarchyLevel::SCOPE_NONE && $otherNone) {
            return 'Only one level can have scope None (the Staff level).';
        }

        return null;
    }

    /** Only one office shift may be the default. */
    private function afterSave(string $resource, Model $record): void
    {
        if ($resource === 'office-shifts' && $record->is_default) {
            OfficeShift::whereKeyNot($record->id)->where('is_default', true)->update(['is_default' => false]);
        }
    }
}
