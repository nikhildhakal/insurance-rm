<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Controller;
use App\Models\HierarchyAssignment;
use App\Models\HierarchyLevel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Incharge posts: which employee holds which hierarchy level over which area.
 * Only the area field of the level's scope may be sent; one incharge per level per area.
 */
class HierarchyAssignmentController extends Controller
{
    /** The area column each scope uses; company has none. */
    private const AREA_FIELDS = [
        HierarchyLevel::SCOPE_DEPARTMENT => 'hr_department_id',
        HierarchyLevel::SCOPE_PROVINCE => 'province',
        HierarchyLevel::SCOPE_BRANCH => 'branch_id',
    ];

    public function index(): JsonResponse
    {
        $rows = HierarchyAssignment::query()
            ->with(['level', 'employee', 'department:id,name', 'branch:id,branch_name_english'])
            ->get()
            ->map(fn (HierarchyAssignment $a) => $this->present($a))
            ->sortBy([['level.rank', 'asc'], ['area_label', 'asc']])
            ->values();

        return response()->json($rows);
    }

    public function store(Request $request): JsonResponse
    {
        $assignment = HierarchyAssignment::create($this->validated($request));

        return response()->json($this->present($assignment), 201);
    }

    public function update(Request $request, HierarchyAssignment $assignment): JsonResponse
    {
        $assignment->update($this->validated($request, $assignment));

        return response()->json($this->present($assignment->fresh()));
    }

    public function destroy(HierarchyAssignment $assignment): JsonResponse
    {
        $assignment->delete();

        return response()->json(['message' => 'Deleted']);
    }

    /** @return array{hierarchy_level_id:int, employee_id:int, hr_department_id:?int, province:?string, branch_id:?int} */
    private function validated(Request $request, ?HierarchyAssignment $current = null): array
    {
        $data = $request->validate([
            'hierarchy_level_id' => ['required', 'integer', 'exists:hierarchy_levels,id'],
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')->whereNull('deleted_at')],
            'hr_department_id' => ['nullable', 'integer', 'exists:hr_departments,id'],
            'province' => ['nullable', Rule::in(array_map('strval', array_keys(EmployeeController::PROVINCES)))],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ]);

        $level = HierarchyLevel::findOrFail($data['hierarchy_level_id']);
        if ($level->scope === HierarchyLevel::SCOPE_NONE) {
            throw ValidationException::withMessages(['hierarchy_level_id' => "Nobody can be assigned to the {$level->name} level."]);
        }

        // Exactly the scope's own area field, and none of the others.
        $own = self::AREA_FIELDS[$level->scope] ?? null;
        $errors = [];
        foreach (self::AREA_FIELDS as $field) {
            $filled = isset($data[$field]) && $data[$field] !== '';
            if ($field === $own && ! $filled) {
                $errors[$field] = "Choose the area this {$level->name} covers.";
            } elseif ($field !== $own && $filled) {
                $errors[$field] = "The {$level->name} level does not use this field.";
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $row = ['hierarchy_level_id' => $level->id, 'employee_id' => (int) $data['employee_id']]
            + array_fill_keys(array_values(self::AREA_FIELDS), null);
        if ($own) {
            $row[$own] = $own === 'province' ? (string) $data[$own] : (int) $data[$own];
        }

        $taken = HierarchyAssignment::query()
            ->with('employee')
            ->where('hierarchy_level_id', $level->id)
            ->when($current, fn ($q) => $q->whereKeyNot($current->id))
            ->when($own, fn ($q) => $q->where($own, $row[$own]))
            ->first();
        if ($taken) {
            $name = $taken->employee?->full_name ?? 'another employee';
            abort(response()->json(['message' => "This post already has an incharge: {$name}."], 422));
        }

        return $row;
    }

    private function present(HierarchyAssignment $assignment): array
    {
        $assignment->loadMissing(['level', 'employee', 'department:id,name', 'branch:id,branch_name_english']);
        $level = $assignment->level;

        return [
            'id' => $assignment->id,
            'hierarchy_level_id' => $assignment->hierarchy_level_id,
            'employee_id' => $assignment->employee_id,
            'level' => ['id' => $level->id, 'name' => $level->name, 'rank' => $level->rank, 'scope' => $level->scope],
            'employee' => $assignment->employee ? [
                'id' => $assignment->employee->id,
                'full_name' => $assignment->employee->full_name,
                'staff_id' => $assignment->employee->staff_id,
            ] : null,
            'area_label' => match ($level->scope) {
                HierarchyLevel::SCOPE_DEPARTMENT => $assignment->department?->name,
                HierarchyLevel::SCOPE_PROVINCE => 'Province: '.(EmployeeController::PROVINCES[(int) $assignment->province] ?? $assignment->province),
                HierarchyLevel::SCOPE_BRANCH => $assignment->branch?->branch_name_english,
                default => 'Whole company',
            },
            'hr_department_id' => $assignment->hr_department_id,
            'province' => $assignment->province,
            'branch_id' => $assignment->branch_id,
        ];
    }
}
