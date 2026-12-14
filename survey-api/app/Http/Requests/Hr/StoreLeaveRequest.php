<?php

namespace App\Http\Requests\Hr;

use App\Models\Leave;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeaveRequest extends FormRequest
{
    /**
     * Own leave needs "request leave"; leave for someone else needs "manage leaves".
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $employeeId = $this->integer('employee_id') ?: $user->id;

        return $employeeId === (int) $user->id
            ? $user->can('request leave') || $user->can('manage leaves')
            : $user->can('manage leaves');
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->whereNull('deleted_at')],
            'leave_type_id' => ['required', 'integer', 'exists:leave_types,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'half_day' => ['nullable', Rule::in(Leave::HALF_DAYS)],
            'leave_reason' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'employee_id.exists' => 'No employee record exists for this user. Ask HR to add you as an employee.',
        ];
    }

    /** Requests for oneself fall back to the signed-in user's employee record. */
    public function employeeId(): int
    {
        return $this->integer('employee_id') ?: (int) $this->user()->id;
    }
}
