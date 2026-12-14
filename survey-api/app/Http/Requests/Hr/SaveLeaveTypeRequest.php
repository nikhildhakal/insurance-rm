<?php

namespace App\Http\Requests\Hr;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveLeaveTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage leave types');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('leave_types', 'name')->ignore($this->route('leaveType'))],
            // Null = untracked (no yearly allowance, e.g. unpaid leave).
            'allocated_days' => ['nullable', 'numeric', 'min:0', 'max:366', 'multiple_of:0.5'],
            // True = count weekends and holidays too (e.g. maternity leave).
            'counts_non_working_days' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }
}
