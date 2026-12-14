<?php

namespace App\Http\Requests\Hr;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Add or edit a trainer ("manage trainers").
 */
class SaveTrainerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage trainers');
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:191'],
            'contact_no' => ['nullable', 'string', 'max:20'],
            'expertise' => ['nullable', 'string', 'max:500'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ];
    }
}
