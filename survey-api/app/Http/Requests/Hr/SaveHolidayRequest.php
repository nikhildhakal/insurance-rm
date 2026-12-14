<?php

namespace App\Http\Requests\Hr;

use Illuminate\Foundation\Http\FormRequest;

class SaveHolidayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage hr settings');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:2000'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            // Null = every branch.
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'is_published' => ['boolean'],
        ];
    }
}
