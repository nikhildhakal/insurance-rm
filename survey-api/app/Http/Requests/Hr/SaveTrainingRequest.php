<?php

namespace App\Http\Requests\Hr;

use App\Models\Training;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Add or edit a training and its attending employees ("manage trainings").
 */
class SaveTrainingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage trainings');
    }

    public function rules(): array
    {
        return [
            'training_type_id' => ['required', 'integer', 'exists:training_types,id'],
            'trainer_id' => ['required', 'integer', 'exists:trainers,id'],
            'employee_ids' => ['required', 'array', 'min:1', 'max:500'],
            'employee_ids.*' => ['integer', 'distinct', 'exists:employees,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'training_cost' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'status' => ['nullable', Rule::in(Training::STATUSES)],
            'description' => ['nullable', 'string', 'max:5000'],
            'remarks' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'employee_ids.required' => 'Select at least one employee.',
            'employee_ids.min' => 'Select at least one employee.',
        ];
    }

    /** The training's own columns; an empty status falls back to pending. */
    public function trainingData(): array
    {
        $data = collect($this->validated())->except('employee_ids')->all();
        $data['status'] ??= 'pending';

        return $data;
    }

    /** @return list<int> */
    public function employeeIds(): array
    {
        return array_map('intval', $this->validated('employee_ids'));
    }
}
