<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'department_id' => 'nullable|exists:departments,id',
            'department_name' => 'nullable|required_without:department_id|string|max:255',
            'department_code' => 'nullable|string|max:255',
            'product_code' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('products', 'product_code')->whereNull('deleted_at'),
            ],
            'department_name_np' => 'nullable|string|max:255',
            'product_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('products', 'product_name')->whereNull('deleted_at'),
            ],
            'product_name_np' => 'nullable|string|max:255',
            'short_form' => 'nullable|string|max:255',
            'is_enabled' => 'sometimes|boolean',
            'remarks' => 'nullable|string|max:2000',
        ];
    }
}
