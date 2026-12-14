<?php

namespace App\Http\Requests\Hr;

use Illuminate\Foundation\Http\FormRequest;

class UpsertLeaveBalanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage leaves');
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'leave_type_id' => ['required', 'integer', 'exists:leave_types,id'],
            'fiscal_year_id' => ['required', 'integer', 'exists:fiscal_years,id'],
            'allocated_days' => ['required', 'numeric', 'min:0', 'max:366', 'multiple_of:0.5'],
        ];
    }
}
