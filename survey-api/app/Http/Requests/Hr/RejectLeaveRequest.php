<?php

namespace App\Http\Requests\Hr;

use Illuminate\Foundation\Http\FormRequest;

class RejectLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('reject', $this->route('leave'));
    }

    public function rules(): array
    {
        return ['remarks' => ['required', 'string', 'max:255']];
    }

    public function messages(): array
    {
        return ['remarks.required' => 'Please give a reason for rejecting this leave.'];
    }
}
