<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateProductRequest extends StoreProductRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        $product = $this->route('product');
        $productId = is_object($product) ? $product->getKey() : $product;

        $rules['department_name'] = 'sometimes|nullable|string|max:255';
        $rules['product_name'] = [
            'sometimes',
            'required',
            'string',
            'max:255',
            Rule::unique('products', 'product_name')
                ->whereNull('deleted_at')
                ->ignore($productId, 'id'),
        ];
        $rules['product_code'] = [
            'nullable',
            'string',
            'max:255',
            Rule::unique('products', 'product_code')
                ->whereNull('deleted_at')
                ->ignore($productId, 'id'),
        ];

        return $rules;
    }
}
