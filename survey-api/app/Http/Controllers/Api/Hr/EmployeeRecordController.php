<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeContact;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * An employee's own profile lists: emergency contacts, qualifications and
 * work experience. The {resource} route segment picks the list.
 */
class EmployeeRecordController extends Controller
{
    public const RESOURCES = ['contacts', 'qualifications', 'work-experiences'];

    public function index(Employee $employee, string $resource): JsonResponse
    {
        return response()->json($this->relation($employee, $resource)->with($this->with($resource))->get());
    }

    public function store(Request $request, Employee $employee, string $resource): JsonResponse
    {
        $data = $request->validate($this->rules($resource));

        $record = DB::transaction(function () use ($employee, $resource, $data) {
            $record = $this->relation($employee, $resource)->create($data);
            $this->afterSave($record);

            return $record;
        });

        return response()->json($record->load($this->with($resource)), 201);
    }

    public function update(Request $request, Employee $employee, string $resource, int $id): JsonResponse
    {
        $record = $this->relation($employee, $resource)->findOrFail($id);
        $data = $request->validate($this->rules($resource));

        DB::transaction(function () use ($record, $data) {
            $record->update($data);
            $this->afterSave($record);
        });

        return response()->json($record->fresh()->load($this->with($resource)));
    }

    public function destroy(Employee $employee, string $resource, int $id): JsonResponse
    {
        $this->relation($employee, $resource)->findOrFail($id)->delete();

        return response()->json(['message' => 'Deleted']);
    }

    private function relation(Employee $employee, string $resource): HasMany
    {
        return match ($resource) {
            'contacts' => $employee->contacts(),
            'qualifications' => $employee->qualifications(),
            'work-experiences' => $employee->workExperiences(),
        };
    }

    private function with(string $resource): array
    {
        return match ($resource) {
            'contacts' => ['relationType:id,name', 'country:id,name'],
            'qualifications' => ['educationLevel:id,name', 'language:id,name', 'skill:id,name'],
            'work-experiences' => [],
        };
    }

    private function rules(string $resource): array
    {
        return match ($resource) {
            'contacts' => [
                'relation_type_id' => ['nullable', 'integer', 'exists:relation_types,id'],
                'is_primary' => ['boolean'],
                'is_dependent' => ['boolean'],
                'contact_name' => ['required', 'string', 'max:191'],
                'work_phone' => ['nullable', 'string', 'max:30'],
                'work_phone_ext' => ['nullable', 'string', 'max:10'],
                'personal_phone' => ['nullable', 'string', 'max:30'],
                'home_phone' => ['nullable', 'string', 'max:30'],
                'work_email' => ['nullable', 'email', 'max:191'],
                'personal_email' => ['nullable', 'email', 'max:191'],
                'address1' => ['nullable', 'string', 'max:191'],
                'address2' => ['nullable', 'string', 'max:191'],
                'city' => ['nullable', 'string', 'max:100'],
                'state' => ['nullable', 'string', 'max:100'],
                'zip' => ['nullable', 'string', 'max:20'],
                'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            ],
            'qualifications' => [
                'education_level_id' => ['nullable', 'integer', 'exists:qualification_education_levels,id'],
                'institution_name' => ['required', 'string', 'max:191'],
                'from_date' => ['nullable', 'date'],
                'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
                'language_id' => ['nullable', 'integer', 'exists:qualification_languages,id'],
                'skill_id' => ['nullable', 'integer', 'exists:qualification_skills,id'],
                'description' => ['nullable', 'string', 'max:5000'],
            ],
            'work-experiences' => [
                'company_name' => ['required', 'string', 'max:191'],
                'post' => ['required', 'string', 'max:191'],
                'from_date' => ['nullable', 'date'],
                'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
                'description' => ['nullable', 'string', 'max:5000'],
            ],
        };
    }

    /** An employee has at most one primary emergency contact. */
    private function afterSave(Model $record): void
    {
        if ($record instanceof EmployeeContact && $record->is_primary) {
            EmployeeContact::where('employee_id', $record->employee_id)
                ->whereKeyNot($record->id)
                ->where('is_primary', true)
                ->update(['is_primary' => false]);
        }
    }
}
