<?php

namespace App\Http\Requests\Accounting;

use App\Models\Account\AccountHeadMapping;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Create or replace one ledger head mapping row. Side and party tag come from the component. */
class AccountHeadMappingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'voucher_type' => ['required', 'string', Rule::in(AccountHeadMapping::VOUCHER_TYPES)],
            'component' => [
                'required',
                'string',
                Rule::in(array_keys(AccountHeadMapping::COMPONENTS[$this->input('voucher_type')] ?? [])),
            ],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'chart_of_account_id' => [
                'required',
                'integer',
                Rule::exists('chart_of_accounts', 'id')->whereNull('deleted_at'),
            ],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'component.in' => 'This component does not belong to the selected voucher type.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                // The unique key treats NULL departments as distinct, so check the scope here.
                $current = $this->route('account_head_mapping');
                $duplicate = AccountHeadMapping::query()
                    ->where('voucher_type', $this->input('voucher_type'))
                    ->where('component', $this->input('component'))
                    ->when(
                        $this->input('department_id'),
                        fn ($q, $departmentId) => $q->where('department_id', $departmentId),
                        fn ($q) => $q->whereNull('department_id'),
                    )
                    ->when($current, fn ($q) => $q->whereKeyNot($current->getKey()))
                    ->exists();

                if ($duplicate) {
                    $validator->errors()->add(
                        'component',
                        $this->input('department_id')
                            ? 'This component already has a ledger head for this class.'
                            : 'This component already has a ledger head for all classes.',
                    );
                }
            },
        ];
    }

    /** Validated row with side and party tag filled from the component definition. */
    public function mappingData(): array
    {
        $data = $this->validated();
        $definition = AccountHeadMapping::componentDefinition($data['voucher_type'], $data['component']);

        return [
            'voucher_type' => $data['voucher_type'],
            'component' => $data['component'],
            'department_id' => $data['department_id'] ?? null,
            'chart_of_account_id' => $data['chart_of_account_id'],
            'side' => $definition['side'],
            'party_role' => $definition['party_role'],
            'sort_order' => $data['sort_order'] ?? array_search($data['component'], array_keys(AccountHeadMapping::COMPONENTS[$data['voucher_type']]), true),
            'is_active' => $data['is_active'] ?? true,
            'updated_by' => $this->user()?->id,
        ];
    }
}
